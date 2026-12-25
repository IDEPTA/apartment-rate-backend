<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\Buildings\BuildingResource;
use App\Filament\Resources\ManagementCompanies\ManagementCompanyResource;
use App\Modules\Address\Models\Address;
use App\Modules\Building\Models\Building;
use App\Modules\Building\Models\ManagementCompany;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Number;

class HousingOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Жилой фонд';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $key = 'housing:overview:'.Redis::get('housing:version');
        $cached = Redis::get($key);
        if (is_string($cached)) {
            [$buildings, $addresses, $companies] = json_decode($cached, true, flags: JSON_THROW_ON_ERROR);
        } else {
            [$buildings, $addresses, $companies] = [Building::count(), Address::count(), ManagementCompany::count()];
            Redis::setex($key, 300, json_encode([$buildings, $addresses, $companies], JSON_THROW_ON_ERROR));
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
        ];
    }
}
