<?php

namespace App\Filament\Resources\Places\Schemas;

use App\Enums\OsmType;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class PlaceInfolist
{
    /**
     * Формирует карточку объекта OSM.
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
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 4])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('name')
                        ->label('Название')
                        ->placeholder('Без названия')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->columnSpanFull(),
                    TextEntry::make('category.code')
                        ->label('Категория')
                        ->badge()
                        ->color('gray')
                        ->placeholder('—')
                        ->wrap(),
                    TextEntry::make('brand.name')
                        ->label('Бренд')
                        ->placeholder('Не указан')
                        ->wrap(),
                    TextEntry::make('osm_type')
                        ->label('Тип OSM')
                        ->badge()
                        ->color('gray')
                        ->formatStateUsing(fn (OsmType $state): string => $state->label()),
                    TextEntry::make('is_active')
                        ->label('Статус')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state
                            ? 'Активен'
                            : 'Неактивен')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                        ->icon(fn (bool $state): Heroicon => $state
                            ? Heroicon::OutlinedCheckCircle
                            : Heroicon::OutlinedMinusCircle),
                ]),
            Section::make('Местоположение')
                ->icon(Heroicon::OutlinedMapPin)
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 1])
                ->schema([
                    TextEntry::make('address.full_address')
                        ->label('Адрес')
                        ->placeholder('Не указан')
                        ->wrap()
                        ->columnSpanFull(),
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
                ->viewData(['useCoordinates' => true])
                ->columnSpan(['default' => 'full', 'lg' => 2]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('osm_id')
                        ->label('ID OSM')
                        ->copyable(),
                    TextEntry::make('created_at')
                        ->label('Создан')
                        ->dateTime('d.m.Y H:i')
                        ->placeholder('—'),
                    TextEntry::make('updated_at')
                        ->label('Обновлён')
                        ->dateTime('d.m.Y H:i')
                        ->placeholder('—'),
                ]),
        ]);
    }
}
