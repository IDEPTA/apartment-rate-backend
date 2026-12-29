<?php

namespace App\Filament\Resources\Districts\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class DistrictsTable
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
            TextColumn::make('name')->label('Название')->searchable()->sortable(),
            TextColumn::make('city.name')->label('Населённый пункт')->searchable()->sortable()->toggleable(),
            TextColumn::make('city.region.name')->label('Регион')->sortable()->toggleable(),
            TextColumn::make('fias_id')->label('ФИАС ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('addresses_count')->label('Адреса')->counts('addresses')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('city_id')->label('Населённый пункт')->relationship('city', 'name')->searchable(),
            TernaryFilter::make('fias_id')->label('Есть ФИАС ID')->nullable(),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
