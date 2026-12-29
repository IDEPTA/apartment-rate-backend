<?php

namespace App\Filament\Resources\Cities\Schemas;

use App\Enums\CityType;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class CityInfolist
{
    /**
     * Формирует карточку населённого пункта.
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
                    TextEntry::make('name')
                        ->label('Название')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->columnSpanFull()
                        ->placeholder('—'),
                    TextEntry::make('type')
                        ->label('Тип')
                        ->formatStateUsing(fn (CityType $state): string => $state->label())
                        ->badge()
                        ->color('gray')
                        ->placeholder('—'),
                    TextEntry::make('region.name')
                        ->label('Регион')
                        ->wrap()
                        ->placeholder('—'),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('fias_id')
                        ->label('ФИАС ID')
                        ->copyable()
                        ->wrap()
                        ->placeholder('—'),
                ]),
        ]);
    }
}
