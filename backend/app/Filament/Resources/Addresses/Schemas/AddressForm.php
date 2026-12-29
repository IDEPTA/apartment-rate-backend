<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Exists;

class AddressForm
{
    /**
     * Формирует форму редактирования адреса.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedInformationCircle)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    Textarea::make('full_address')
                        ->label('Полный адрес')
                        ->required()
                        ->columnSpanFull(),
                    Select::make('city_id')
                        ->label('Населённый пункт')
                        ->relationship('city', 'name')
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('district_id', null)),
                    Select::make('district_id')
                        ->label('Район')
                        ->relationship('district', 'name', fn (Builder $query, Get $get): Builder => $query->where('city_id', $get('city_id')))
                        ->searchable()
                        ->disabled(fn (Get $get): bool => blank($get('city_id')))
                        ->dehydrated()
                        ->exists('districts', 'id', fn (Exists $rule, Get $get): Exists => $rule->where('city_id', $get('city_id'))),
                ]),
            Section::make('Местоположение')
                ->icon(Heroicon::OutlinedMapPin)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextInput::make('latitude')
                        ->label('Широта')
                        ->numeric()
                        ->step('any')
                        ->minValue(-90)
                        ->maxValue(90)
                        ->requiredWith('longitude'),
                    TextInput::make('longitude')
                        ->label('Долгота')
                        ->numeric()
                        ->step('any')
                        ->minValue(-180)
                        ->maxValue(180)
                        ->requiredWith('latitude'),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextInput::make('fias_id')
                        ->label('ФИАС ID')
                        ->uuid()
                        ->unique(ignoreRecord: true),
                    TextInput::make('oktmo')
                        ->label('ОКТМО')
                        ->regex('/^\d{8}(?:\d{3})?$/D'),
                ]),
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
