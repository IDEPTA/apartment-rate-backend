<?php

namespace App\Filament\Resources\Regions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class RegionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Название'),
            TextEntry::make('fias_id')->label('ФИАС ID'),
        ]);
    }
}
