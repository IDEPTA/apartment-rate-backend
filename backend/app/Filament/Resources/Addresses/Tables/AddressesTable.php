<?php

namespace App\Filament\Resources\Addresses\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class AddressesTable
{
    /**
     * Настраивает таблицу ресурса.
     *
     * @param Table $table
     *
     * @return Table
     */
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('full_address')->label('Полный адрес')->searchable()->wrap()->sortable(),
            TextColumn::make('latitude')->label('Широта')->placeholder('—')->toggleable(),
            TextColumn::make('longitude')->label('Долгота')->placeholder('—')->toggleable(),
            TextColumn::make('city.name')->label('Населённый пункт')->searchable()->sortable()->toggleable(),
            TextColumn::make('district.name')->label('Район')->sortable()->toggleable(),
            TextColumn::make('oktmo')->label('ОКТМО')->searchable()->sortable()->toggleable(),
            TextColumn::make('fias_id')->label('ФИАС ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')->label('Обновлён')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('city_id')->label('Населённый пункт')->relationship('city', 'name')->searchable(),
            SelectFilter::make('district_id')->label('Район')->relationship('district', 'name')->searchable(),
            TernaryFilter::make('fias_id')->label('Есть ФИАС ID')->nullable(),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple);
    }
}
