<?php

namespace App\Modules\Address\Services;

use App\Integrations\Dadata\DadataService;
use App\Modules\Address\Models\Address;

class AddressLocationService
{
    public function __construct(private readonly DadataService $dadata) {}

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
            ->update(['location' => sprintf('SRID=4326;POINT(%F %F)', $coordinates['longitude'], $coordinates['latitude'])]);

        return $address->refresh();
    }
}
