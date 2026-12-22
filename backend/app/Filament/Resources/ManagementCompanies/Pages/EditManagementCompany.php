<?php

namespace App\Filament\Resources\ManagementCompanies\Pages;

use App\Filament\Resources\ManagementCompanies\ManagementCompanyResource;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditManagementCompany extends EditRecord
{
    protected static string $resource = ManagementCompanyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Просмотр'),
        ];
    }
}
