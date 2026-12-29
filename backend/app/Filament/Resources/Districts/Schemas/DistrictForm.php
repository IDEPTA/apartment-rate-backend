<?php

namespace App\Filament\Resources\Districts\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class DistrictForm
{
    /**
     * Формирует форму редактирования района.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedMap)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Название')
                        ->required()
                        ->maxLength(255),
                    Select::make('city_id')
                        ->label('Населённый пункт')
                        ->relationship('city', 'name')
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
