<?php

namespace App\Filament\Resources\ManagementCompanies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ManagementCompanyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Название'),
            TextInput::make('ogrn')->label('ОГРН')->required()->regex('/^\d{13}(?:\d{2})?$/D')->unique(ignoreRecord: true),
            TextInput::make('kpp')->label('КПП')->regex('/^\d{9}$/D'),
        ]);
    }
}
