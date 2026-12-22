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
use Illuminate\Support\Number;

class HousingOverview extends StatsOverviewWidget
{
    protected ?string $heading = 'Жилой фонд';

    protected ?string $pollingInterval = null;

    protected function getStats(): array
    {
        return [
            Stat::make('Дома', Number::format(Building::count(), locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->url(BuildingResource::getUrl()),
            Stat::make('Адреса', Number::format(Address::count(), locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedMapPin)
                ->url(AddressResource::getUrl()),
            Stat::make('Управляющие компании', Number::format(ManagementCompany::count(), locale: app()->getLocale()))
                ->icon(Heroicon::OutlinedBuildingOffice)
                ->url(ManagementCompanyResource::getUrl()),
        ];
    }
}
