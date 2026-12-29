<?php

namespace App\Integrations\Dadata;

use Illuminate\Support\Facades\Http;
use RuntimeException;
use UnexpectedValueException;

/**
 * [Description DadataService]
 */
class DadataService
{

    /**
     * @param string $fullAddress
     * @param string|null $houseFiasId
     *
     * @return array|null
     */
    public function findAddressCoordinates(
        string $fullAddress,
        ?string $houseFiasId = null
    ): ?array {
        $token = config('services.dadata.token');
        $secret = config('services.dadata.secret');
        if (blank($token) || blank($secret)) {
            throw new RuntimeException('Для DaData нужны DADATA_API_KEY и DADATA_SECRET_KEY.');
        }

        $address = Http::acceptJson()
            ->withToken($token, 'Token')
            ->withHeaders(['X-Secret' => $secret])
            ->connectTimeout(3)
            ->timeout(10)
            ->post('https://cleaner.dadata.ru/api/v1/clean/address', [$fullAddress])
            ->throw()
            ->json('0');

        if (! is_array($address) || ! isset($address['qc_geo'])) {
            throw new UnexpectedValueException('DaData вернула некорректный ответ для адреса.');
        }

        if ((string) $address['qc_geo'] !== '0') {
            return null;
        }

        if ($houseFiasId !== null && strcasecmp($houseFiasId, $address['house_fias_id'] ?? '') !== 0) {
            return null;
        }

        $latitude = $address['geo_lat'] ?? null;
        $longitude = $address['geo_lon'] ?? null;

        if (! is_numeric($latitude) || ! is_numeric($longitude) || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
            throw new UnexpectedValueException('DaData вернула некорректные координаты.');
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude
        ];
    }
}
