<?php

namespace App\Modules\Address\Services;

use App\Modules\Address\Models\Address;

class AddressLocationService
{
    public function resolve(Address $address): Address
    {
        if ($address->location !== null) {
            return $address;
        }

        $coordinates = $this->lookupCoordinates($address->full_address);
        if ($coordinates === null) {
            return $address;
        }

        $address->newQuery()
            ->whereKey($address->getKey())
            ->where('full_address', $address->full_address)
            ->whereNull('location')
            ->update(['location' => sprintf('SRID=4326;POINT(%F %F)', $coordinates['longitude'], $coordinates['latitude'])]);

        return $address->refresh();
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    private function lookupCoordinates(string $fullAddress): ?array
    {
        // TODO: запросить полный адрес в DaData и вернуть координаты при точном совпадении дома.
        return null;
    }
}
