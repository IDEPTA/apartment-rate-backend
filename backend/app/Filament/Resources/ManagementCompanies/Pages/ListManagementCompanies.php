<?php

namespace App\Filament\Resources\ManagementCompanies\Pages;

use App\Filament\Resources\ManagementCompanies\ManagementCompanyResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListManagementCompanies extends ListRecords
{
    protected static string $resource = ManagementCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Добавить'),
        ];
    }
}
