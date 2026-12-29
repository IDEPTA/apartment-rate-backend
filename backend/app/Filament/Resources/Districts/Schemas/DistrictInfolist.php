<?php

namespace App\Filament\Resources\Districts\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class DistrictInfolist
{
    /**
     * Формирует карточку района.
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
                    TextEntry::make('name')
                        ->label('Название')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->columnSpanFull()
                        ->placeholder('—'),
                    TextEntry::make('city.name')
                        ->label('Населённый пункт')
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('city.region.name')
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
