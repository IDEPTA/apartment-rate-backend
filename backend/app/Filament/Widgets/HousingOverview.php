<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\Buildings\BuildingResource;
use App\Filament\Resources\Cities\CityResource;
use App\Filament\Resources\ManagementCompanies\ManagementCompanyResource;
use App\Filament\Resources\Places\PlaceResource;
use App\Modules\Address\Models\Address;
use App\Modules\Address\Models\City;
use App\Modules\Building\Models\Building;
use App\Modules\Building\Models\ManagementCompany;
use App\Modules\Place\Models\Place;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Number;

class HousingOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Жилой фонд и инфраструктура';

    protected ?string $pollingInterval = null;

    /**
     * Формирует показатели жилого фонда и инфраструктуры.
     *
     * @return array
     */
    protected function getStats(): array
    {
        $housingVersion = Redis::get('housing:version');
        $key = 'housing:overview:'.$housingVersion;
        $cached = Redis::get($key);

        if (is_string($cached)) {
            [$buildings, $addresses, $companies] = json_decode(
                $cached,
                true,
                flags: JSON_THROW_ON_ERROR
            );
        } else {
            [$buildings, $addresses, $companies] = [
                Building::count(),
                Address::count(),
                ManagementCompany::count(),
            ];
            Redis::setex($key, 300, json_encode(
                [$buildings, $addresses, $companies],
                JSON_THROW_ON_ERROR
            ));
        }

        $citiesKey = 'housing:overview:cities:'.$housingVersion;
        $cachedCities = Redis::get($citiesKey);

        if (is_string($cachedCities)) {
            $cities = (int) $cachedCities;
        } else {
            $cities = City::count();
            Redis::setex($citiesKey, 300, (string) $cities);
        }

        $placesKey = 'osm:overview:places';
        $cachedPlaces = Redis::get($placesKey);

        if (is_string($cachedPlaces)) {
            $places = (int) $cachedPlaces;
        } else {
            $places = Place::count();
            Redis::setex($placesKey, 300, (string) $places);
        }

        return [
            Stat::make('Дома', Number::format($buildings, locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->url(BuildingResource::getUrl()),
            Stat::make('Адреса', Number::format($addresses, locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedMapPin)
                ->url(AddressResource::getUrl()),
            Stat::make('Управляющие компании', Number::format($companies, locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedBuildingOffice)
                ->url(ManagementCompanyResource::getUrl()),
            Stat::make('Населённые пункты', Number::format($cities, locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->url(CityResource::getUrl()),
            Stat::make('Объекты', Number::format($places, locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->url(PlaceResource::getUrl()),
        ];
    }
}
