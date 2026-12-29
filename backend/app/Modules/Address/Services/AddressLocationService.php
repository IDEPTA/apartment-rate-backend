<?php

namespace App\Modules\Address\Services;

use App\Integrations\Dadata\DadataService;
use App\Modules\Address\Models\Address;

/**
 * Сервис определения и сохранения координат адреса через DaData.
 * Service for resolving and storing address coordinates via DaData.
 */
class AddressLocationService
{
    /**
     * Подключает сервис геокодирования DaData.
     *
     * @param DadataService $dadata
     */
    public function __construct(private readonly DadataService $dadata) {}

    /**
     * Получает и сохраняет недостающие координаты адреса.
     *
     * @param Address $address
     *
     * @return Address
     */
    public function resolve(Address $address): Address
    {
        if ($address->location !== null) {
            return $address;
        }

        $coordinates = $this->dadata->findAddressCoordinates(
            $address->full_address,
            $address->fias_id
        );

        if ($coordinates === null) {
            return $address;
        }

        $address->newQuery()
            ->whereKey($address->getKey())
            ->where('full_address', $address->full_address)
            ->where('fias_id', $address->fias_id)
            ->whereNull('location')
            ->update([
                'location' => sprintf(
                    'SRID=4326;POINT(%F %F)',
                    $coordinates['longitude'],
                    $coordinates['latitude']
                ),
            ]);

        return $address->refresh();
    }
}
