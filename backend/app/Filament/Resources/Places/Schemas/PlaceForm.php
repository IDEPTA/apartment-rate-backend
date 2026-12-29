<?php

namespace App\Filament\Resources\Places\Schemas;

use App\Enums\OsmType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class PlaceForm
{
    /**
     * Формирует поля редактирования объекта OSM.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedInformationCircle)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 3])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Название')
                        ->columnSpanFull(),
                    Select::make('place_category_id')
                        ->label('Категория')
                        ->relationship('category', 'code')
                        ->searchable()
                        ->required(),
                    Select::make('brand_id')
                        ->label('Бренд')
                        ->relationship('brand', 'name')
                        ->searchable(),
                    Toggle::make('is_active')
                        ->label('Активен')
                        ->required(),
                ]),
            Section::make('Местоположение')
                ->icon(Heroicon::OutlinedMapPin)
                ->description('Координаты доступны только для просмотра.')
                ->columnSpan(['default' => 'full', 'lg' => 2])
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    Select::make('address_id')
                        ->label('Адрес')
                        ->relationship('address', 'full_address')
                        ->searchable()
                        ->columnSpanFull(),
                    TextInput::make('latitude')
                        ->label('Широта')
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('longitude')
                        ->label('Долгота')
                        ->disabled()
                        ->dehydrated(false),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->description('Идентификаторы задаются при импорте OSM.')
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->columns(['default' => 1])
                ->compact()
                ->schema([
                    Select::make('osm_type')
                        ->label('Тип OSM')
                        ->options(collect(OsmType::cases())->mapWithKeys(
                            fn (OsmType $type): array => [$type->value => $type->label()]
                        )->all())
                        ->disabled()
                        ->dehydrated(false),
                    TextInput::make('osm_id')
                        ->label('ID OSM')
                        ->disabled()
                        ->dehydrated(false),
                ]),
        ]);
    }
}
