<?php

namespace App\Filament\Resources\Cities\Schemas;

use App\Enums\CityType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CityForm
{
    /**
     * Формирует форму редактирования населённого пункта.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedBuildingLibrary)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Название')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('type')
                        ->label('Тип')
                        ->options(collect(CityType::cases())->mapWithKeys(fn (CityType $type): array => [$type->value => $type->label()])->all())
                        ->required(),
                    Select::make('region_id')
                        ->label('Регион')
                        ->relationship('region', 'name')
                        ->searchable()
                        ->required(),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('fias_id')
                        ->label('ФИАС ID')
                        ->uuid()
                        ->unique(ignoreRecord: true),
                ]),
        ]);
    }
}
