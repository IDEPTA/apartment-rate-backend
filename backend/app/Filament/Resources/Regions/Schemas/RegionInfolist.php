<?php

namespace App\Filament\Resources\Regions\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class RegionInfolist
{
    /**
     * Формирует карточку региона.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Сведения о регионе')
                ->icon(Heroicon::OutlinedGlobeAlt)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('name')
                        ->label('Название')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('fias_id')
                        ->label('ФИАС ID')
                        ->copyable()
                        ->wrap()
                        ->placeholder('—'),
                ]),
        ]);
    }
}
