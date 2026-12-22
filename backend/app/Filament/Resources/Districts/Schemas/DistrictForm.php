<?php

namespace App\Filament\Resources\Districts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DistrictForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Название')->required()->maxLength(255),
            Select::make('city_id')->label('Населённый пункт')->relationship('city', 'name')->searchable()->required(),
            TextInput::make('fias_id')->label('ФИАС ID')->uuid()->unique(ignoreRecord: true),
        ]);
    }
}
