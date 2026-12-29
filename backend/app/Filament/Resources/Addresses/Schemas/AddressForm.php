<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;

class AddressForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('full_address')->label('Полный адрес')->required()->columnSpanFull(),
            TextInput::make('latitude')->label('Широта')->numeric()->step('any')->minValue(-90)->maxValue(90)->requiredWith('longitude'),
            TextInput::make('longitude')->label('Долгота')->numeric()->step('any')->minValue(-180)->maxValue(180)->requiredWith('latitude'),
            Select::make('city_id')->label('Населённый пункт')->relationship('city', 'name')->searchable()->live()->afterStateUpdated(fn (Set $set) => $set('district_id', null)),
            Select::make('district_id')
                ->label('Район')
                ->relationship('district', 'name', fn (Builder $query, Get $get): Builder => $query->where('city_id', $get('city_id')))
                ->searchable()
                ->disabled(fn (Get $get): bool => blank($get('city_id')))
                ->dehydrated()
                ->exists('districts', 'id', fn (Exists $rule, Get $get): Exists => $rule->where('city_id', $get('city_id'))),
            TextInput::make('fias_id')->label('ФИАС ID')->uuid()->unique(ignoreRecord: true),
            TextInput::make('oktmo')->label('ОКТМО')->regex('/^\d{8}(?:\d{3})?$/D'),
        ]);
    }

    public static function withLocation(array $data): array
    {
        $data['location'] = filled($data['latitude']) && filled($data['longitude'])
            ? "SRID=4326;POINT({$data['longitude']} {$data['latitude']})"
            : null;

        unset($data['latitude'], $data['longitude']);

        return $data;
    }
}
