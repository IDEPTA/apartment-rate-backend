<?php

namespace App\Modules\Rating\Services;

use App\Integrations\Dadata\DadataService;
use App\Integrations\Valhalla\ValhallaService;
use App\Modules\Address\Models\Address;
use App\Modules\Address\Services\AddressLocationService;
use App\Modules\Place\Models\Place;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

/**
 * Сервис оценки жилья по инфраструктуре и маршрутам.
 * Rates housing based on nearby amenities and travel routes.
 */
class RatingService
{
    /**
     * Подключает сервисы геокодирования и маршрутизации.
     *
     * @param AddressLocationService $locations
     * @param DadataService $dadata
     * @param ValhallaService $router
     */
    public function __construct(
        private readonly AddressLocationService $locations,
        private readonly DadataService $dadata,
        private readonly ValhallaService $router,
    ) {}

    /**
     * Рассчитывает оценку жилья по инфраструктуре и маршрутам.
     *
     * @param array $data
     *
     * @return array
     * @throws NotFoundHttpException
     * @throws ValidationException
     * @throws UnprocessableEntityHttpException
     */
    public function rate(array $data): array
    {
        $address = $this->findAddress($data['address'], 'address');

        if ($address === null) {
            throw new NotFoundHttpException('Адрес жилья не найден.');
        }

        $home = $this->coordinates($address, $address->full_address);

        if ($home === null) {
            throw ValidationException::withMessages(['address' => 'Не удалось определить точные координаты дома.']);
        }

        $criteria = [
            // Что за ублюдство ? что за "Продуктовый магазин" и тд ?
            'groceries' => ['Продуктовый магазин', ['shop=supermarket', 'shop=convenience', 'shop=grocery'], 800],
            'pharmacy' => ['Аптека', ['amenity=pharmacy'], 1000],
        ];

        if ($data['has_children'] ?? false) {
            $criteria['school'] = ['Школа', ['amenity=school'], 1000];
            $criteria['playground'] = ['Детская площадка', ['leisure=playground'], 500];
        }

        if ($data['has_pets'] ?? false) {
            // Добавь зоомагазины, вет аптеки и тд
            $criteria['park'] = ['Парк для прогулок', ['leisure=park'], 1000];
        }

        if (isset($data['has_car']) && ! $data['has_car']) {
            $criteria['transit'] = [
                'Остановка',
                ['highway=bus_stop', 'public_transport=platform', 'railway=tram_stop'],
                500,
            ];
        }

        $point = 'ST_SetSRID(ST_MakePoint(?, ?), 4326)::geography';
        $bindings = [$home['lon'], $home['lat']];
        $nearby = Place::where('is_active', true)
            ->whereRaw("ST_DWithin(location, {$point}, 5000)", $bindings);
        $hasCoverage = (clone $nearby)->exists();
        $reasons = [];

        foreach ($criteria as $key => [$label, $codes, $target]) {
            $place = $hasCoverage ? (clone $nearby)
                ->whereHas('category', fn ($query) => $query->whereIn('code', $codes))
                ->select('name')->selectRaw("ST_Distance(location, {$point}) AS distance", $bindings)
                ->orderBy('distance')->orderBy('id')->first() : null;
            $distance = $place ? (int) round($place->distance) : null;
            $reasons[] = [
                'criterion' => $key,
                'points' => $hasCoverage ? $this->points($distance ?? 5000, $target) : null,
                'reason' => match (true) {
                    ! $hasCoverage => "{$label}: рядом с адресом нет данных об инфраструктуре.",
                    $place === null => "{$label}: среди объектов OSM в радиусе 5 км не найдено.",
                    default => "{$label}: {$distance} м по прямой.",
                },
                'place' => $place?->name,
                'distance_m' => $distance,
                'target_m' => $target,
            ];
        }

        $mode = ($data['has_car'] ?? false) ? 'auto' : 'pedestrian';
        $routes = [];

        foreach (['work_address' => 'Работа', 'study_address' => 'Учёба'] as $field => $label) {

            if (empty($data[$field])) {
                continue;
            }

            $destination = $data[$field];

            if (! array_key_exists($destination, $routes)) {
                $record = $this->findAddress($destination, $field);
                try {
                    $to = $this->coordinates($record, $destination);
                } catch (ServiceUnavailableHttpException) {
                    $to = null;
                }

                $routes[$destination] = $to ? $this->router->route($home, $to, $mode) : null;
            }

            $route = $routes[$destination];
            $reasons[] = [
                'criterion' => $field,
                'points' => $route ? $this->points($route['duration_seconds'], 1800) : null,
                'reason' => $route
                    ? sprintf(
                        '%s: %d мин %s.',
                        $label,
                        (int) ceil($route['duration_seconds'] / 60),
                        $mode === 'auto' ? 'на машине' : 'пешком'
                    )
                    : "{$label}: время в пути определить не удалось.",
                'target_minutes' => 30,
                'route' => $route,
            ];
        }

        $scores = array_filter(array_column($reasons, 'points'), fn ($score) => $score !== null);

        if ($scores === []) {
            throw new UnprocessableEntityHttpException(
                'Недостаточно данных для оценки этого адреса.'
            );
        }

        return [
            'address' => $address->full_address,
            'score' => (int) round(array_sum($scores) / count($scores)),
            'partial' => count($scores) < count($reasons),
            'reasons' => $reasons,
        ];
    }

    /**
     * Ищет однозначное совпадение адреса в базе данных.
     *
     * @param string $text
     * @param string $field
     *
     * @return Address|null
     * @throws ValidationException
     */
    private function findAddress(string $text, string $field): ?Address
    {
        $matches = Address::whereRaw('lower(full_address) = lower(?)', [$text])->limit(2)->get();
        if ($matches->isEmpty()) {
            $matches = Address::whereRaw(
                "right(lower(full_address), char_length(?) + 2) = lower(', ' || ?)",
                [$text, $text]
            )->limit(2)->get();
        }

        if ($matches->count() > 1) {
            throw ValidationException::withMessages([
                $field => 'Найдено несколько адресов. Уточните населённый пункт, улицу и дом.',
            ]);
        }

        return $matches->first();
    }

    /**
     * Получает координаты адреса из базы или DaData.
     *
     * @param Address|null $address
     * @param string $text
     *
     * @return array|null
     * @throws QueryException
     * @throws ServiceUnavailableHttpException
     */
    private function coordinates(?Address $address, string $text): ?array
    {
        try {
            if ($address === null) {
                $coordinates = $this->dadata->findAddressCoordinates($text);

                return $coordinates ? ['lat' => $coordinates['latitude'], 'lon' => $coordinates['longitude']] : null;
            }
            $address = $this->locations->resolve($address);
        } catch (QueryException $e) {
            throw $e;
        } catch (Exception $e) {
            throw new ServiceUnavailableHttpException(null, 'Сервис определения координат временно недоступен.');
        }

        if ($address->location === null) {
            return null;
        }
        $point = Address::whereKey($address->getKey())
            ->selectRaw('ST_X(location::geometry) AS lon, ST_Y(location::geometry) AS lat')->firstOrFail();

        return ['lat' => (float) $point->lat, 'lon' => (float) $point->lon];
    }

    /**
     * Рассчитывает баллы с учётом целевого расстояния или времени.
     *
     * @param int $value
     * @param int $target
     *
     * @return int
     */
    private function points(int $value, int $target): int
    {
        // Full credit within the target; linear decrease to one point at three times the target.
        return max(1, min(100, (int) round(100 - 99 * ($value - $target) / (2 * $target))));
    }
}
