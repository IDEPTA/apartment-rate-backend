<?php

namespace App\Filament\Resources\ManagementCompanies\Pages;

use App\Filament\Resources\ManagementCompanies\ManagementCompanyResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewManagementCompany extends ViewRecord
{
    protected static string $resource = ManagementCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make()->label('Изменить'),
        ];
    }
}
