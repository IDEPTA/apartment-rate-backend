<?php

namespace App\Filament\Resources\Buildings\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BuildingInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('address.full_address')->label('Адрес')->columnSpanFull(),
            TextEntry::make('managementCompany.name')->label('Управляющая компания'),
            TextEntry::make('gis_id')->label('ID дома в ГИС ЖКХ'),
            TextEntry::make('type')->label('Тип дома'),
            TextEntry::make('condition')->label('Состояние'),
            TextEntry::make('management_method')->label('Способ управления'),
            TextEntry::make('cadastral_number')->label('Кадастровый номер'),
            TextEntry::make('total_area')->label('Общая площадь, м²'),
            TextEntry::make('living_area')->label('Жилая площадь, м²'),
            TextEntry::make('dormitory_type')->label('Тип общежития'),
            TextEntry::make('is_regional_dormitory')->label('Региональное общежитие')->formatStateUsing(fn (bool $state): string => $state ? 'Да' : 'Нет')->placeholder('Неизвестно'),
            TextEntry::make('is_municipal_dormitory')->label('Муниципальное общежитие')->formatStateUsing(fn (bool $state): string => $state ? 'Да' : 'Нет')->placeholder('Неизвестно'),
            TextEntry::make('last_synced_at')->label('Обновлено из ГИС ЖКХ')->dateTime('d.m.Y H:i'),
        ]);
    }
}
