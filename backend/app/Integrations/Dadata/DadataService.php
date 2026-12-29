<?php

namespace App\Integrations\Dadata;

use Exception;
use Illuminate\Support\Facades\Http;

/**
 * Сервис получения точных координат адресов через DaData.
 * Retrieves precise address coordinates from DaData.
 */
class DadataService
{

    /**
     * Получает точные координаты дома через DaData.
     *
     * @param string $fullAddress
     * @param string|null $houseFiasId
     *
     * @return array|null
     * @throws Exception
     */
    public function findAddressCoordinates(
        string $fullAddress,
        ?string $houseFiasId = null
    ): ?array {
        $token = config('services.dadata.token');
        $secret = config('services.dadata.secret');

        $address = Http::acceptJson()
            ->withToken($token, 'Token')
            ->withHeaders(['X-Secret' => $secret])
            ->connectTimeout(3)
            ->timeout(10)
            ->post('https://cleaner.dadata.ru/api/v1/clean/address', [$fullAddress])
            ->throw()
            ->json('0');

        if (! is_array($address) || ! isset($address['qc_geo'])) {
            throw new Exception('DaData вернула некорректный ответ для адреса.');
        }

        if ((string) $address['qc_geo'] !== '0') {
            return null;
        }

        if ($houseFiasId !== null && strcasecmp($houseFiasId, $address['house_fias_id'] ?? '') !== 0) {
            return null;
        }

        $latitude = $address['geo_lat'] ?? null;
        $longitude = $address['geo_lon'] ?? null;

        if (
            ! is_numeric($latitude)
            || ! is_numeric($longitude)
            || abs((float) $latitude) > 90
            || abs((float) $longitude) > 180
        ) {
            throw new Exception('DaData вернула некорректные координаты.');
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }
}
