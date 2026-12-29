<?php

namespace App\Filament\Resources\Addresses\Pages;

use App\Filament\Resources\Addresses\AddressResource;
use App\Filament\Resources\Addresses\Schemas\AddressForm;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditAddress extends EditRecord
{
    protected static string $resource = AddressResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return AddressForm::withLocation($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Просмотр'),
        ];
    }
}
