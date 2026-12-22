<?php

namespace App\Filament\Resources\ManagementCompanies\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ManagementCompanyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Название'),
            TextEntry::make('ogrn')->label('ОГРН'),
            TextEntry::make('kpp')->label('КПП'),
        ]);
    }
}
