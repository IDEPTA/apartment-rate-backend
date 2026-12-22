<?php

namespace App\Filament\Resources\Districts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class DistrictInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Название'),
            TextEntry::make('city.name')->label('Населённый пункт'),
            TextEntry::make('city.region.name')->label('Регион'),
            TextEntry::make('fias_id')->label('ФИАС ID'),
        ]);
    }
}
