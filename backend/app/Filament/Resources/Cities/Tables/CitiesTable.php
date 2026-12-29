<?php

namespace App\Filament\Resources\Cities\Tables;

use App\Enums\CityType;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CitiesTable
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
            TextColumn::make('type')->label('Тип')->formatStateUsing(fn (CityType $state): string => $state->label())->sortable()->toggleable(),
            TextColumn::make('region.name')->label('Регион')->searchable()->sortable()->toggleable(),
            TextColumn::make('fias_id')->label('ФИАС ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('districts_count')->label('Районы')->counts('districts')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('region_id')->label('Регион')->relationship('region', 'name')->searchable(),
            SelectFilter::make('type')->label('Тип населённого пункта')->options(collect(CityType::cases())->mapWithKeys(fn (CityType $type): array => [$type->value => $type->label()])->all()),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
