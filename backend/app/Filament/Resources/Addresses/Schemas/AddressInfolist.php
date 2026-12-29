<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;

class AddressInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('full_address')->label('Полный адрес')->columnSpanFull(),
            TextEntry::make('latitude')->label('Широта')->placeholder('—'),
            TextEntry::make('longitude')->label('Долгота')->placeholder('—'),
            TextEntry::make('city.region.name')->label('Регион'),
            TextEntry::make('city.name')->label('Населённый пункт'),
            TextEntry::make('district.name')->label('Район'),
            TextEntry::make('fias_id')->label('ФИАС ID'),
            TextEntry::make('oktmo')->label('ОКТМО'),
            View::make('filament.address-map')->columnSpanFull(),
        ]);
    }
}
