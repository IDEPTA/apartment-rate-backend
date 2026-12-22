<?php

namespace App\Filament\Resources\Cities\Schemas;

use App\Enums\CityType;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CityInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Название'),
            TextEntry::make('type')->label('Тип')->formatStateUsing(fn (CityType $state): string => $state->label()),
            TextEntry::make('region.name')->label('Регион'),
            TextEntry::make('fias_id')->label('ФИАС ID'),
        ]);
    }
}
