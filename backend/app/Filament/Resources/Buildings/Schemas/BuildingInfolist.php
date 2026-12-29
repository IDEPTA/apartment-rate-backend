<?php

namespace App\Filament\Resources\Buildings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class BuildingInfolist
{
    /**
     * Формирует карточку дома.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('address.full_address')
                        ->label('Адрес')
                        ->columnSpanFull()
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('type')
                        ->label('Тип дома')
                        ->badge()
                        ->color('gray')
                        ->placeholder('—'),
                    TextEntry::make('condition')
                        ->label('Состояние')
                        ->badge()
                        ->color('gray')
                        ->placeholder('—'),
                ]),
            Section::make('Управление')
                ->icon(Heroicon::OutlinedBuildingOffice)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('managementCompany.name')
                        ->label('Управляющая компания')
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('management_method')
                        ->label('Способ управления')
                        ->wrap()
                        ->placeholder('—'),
                ]),
            Section::make('Площадь')
                ->icon(Heroicon::OutlinedSquare3Stack3d)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextEntry::make('total_area')
                        ->label('Общая площадь, м²')
                        ->placeholder('—'),
                    TextEntry::make('living_area')
                        ->label('Жилая площадь, м²')
                        ->placeholder('—'),
                ]),
            Section::make('Общежитие')
                ->icon(Heroicon::OutlinedHomeModern)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextEntry::make('dormitory_type')
                        ->label('Тип общежития')
                        ->placeholder('—')
                        ->wrap()
                        ->columnSpanFull(),
                    TextEntry::make('is_regional_dormitory')
                        ->label('Региональное общежитие')
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Да' : 'Нет')
                        ->placeholder('Неизвестно')
                        ->badge()
                        ->color('gray'),
                    TextEntry::make('is_municipal_dormitory')
                        ->label('Муниципальное общежитие')
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Да' : 'Нет')
                        ->placeholder('Неизвестно')
                        ->badge()
                        ->color('gray'),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 3])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('gis_id')
                        ->label('ID дома в ГИС ЖКХ')
                        ->copyable()
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('cadastral_number')
                        ->label('Кадастровый номер')
                        ->copyable()
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('last_synced_at')
                        ->label('Обновлено из ГИС ЖКХ')
                        ->dateTime('d.m.Y H:i')
                        ->placeholder('—'),
                ]),
        ]);
    }
}
