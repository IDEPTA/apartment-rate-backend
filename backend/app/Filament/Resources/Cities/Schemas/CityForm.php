<?php

namespace App\Filament\Resources\Cities\Schemas;

use App\Enums\CityType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CityForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Название')->required()->maxLength(255),
            Select::make('type')->label('Тип')->options(collect(CityType::cases())->mapWithKeys(fn (CityType $type): array => [$type->value => $type->label()])->all())->required(),
            Select::make('region_id')->label('Регион')->relationship('region', 'name')->searchable()->required(),
            TextInput::make('fias_id')->label('ФИАС ID')->uuid()->unique(ignoreRecord: true),
        ]);
    }
}
