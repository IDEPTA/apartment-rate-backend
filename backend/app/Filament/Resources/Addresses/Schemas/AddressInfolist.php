<?php

namespace App\Filament\Resources\Addresses\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class AddressInfolist
{
    /**
     * Формирует карточку адреса.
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
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('full_address')
                        ->label('Полный адрес')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->placeholder('Не указан')
                        ->wrap()
                        ->columnSpanFull(),
                    TextEntry::make('city.region.name')
                        ->label('Регион')
                        ->placeholder('—')
                        ->wrap(),
                    TextEntry::make('city.name')
                        ->label('Населённый пункт')
                        ->placeholder('—')
                        ->wrap(),
                    TextEntry::make('district.name')
                        ->label('Район')
                        ->placeholder('—')
                        ->wrap(),
                ]),
            Section::make('Местоположение')
                ->icon(Heroicon::OutlinedMapPin)
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 1])
                ->schema([
                    TextEntry::make('latitude')
                        ->label('Широта')
                        ->placeholder('—')
                        ->copyable(),
                    TextEntry::make('longitude')
                        ->label('Долгота')
                        ->placeholder('—')
                        ->copyable(),
                ]),
            View::make('filament.address-map')
                ->columnSpan(['default' => 'full', 'lg' => 2]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1, 'sm' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('fias_id')
                        ->label('ФИАС ID')
                        ->placeholder('—')
                        ->copyable()
                        ->wrap(),
                    TextEntry::make('oktmo')
                        ->label('ОКТМО')
                        ->placeholder('—')
                        ->copyable(),
                ]),
        ]);
    }
}
