<?php

namespace App\Filament\Resources\Regions\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RegionsTable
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
            TextColumn::make('cities_count')->label('Населённые пункты')->counts('cities')->sortable()->toggleable(),
            TextColumn::make('fias_id')->label('ФИАС ID')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            Filter::make('has_cities')->label('С населёнными пунктами')->query(fn (Builder $query): Builder => $query->has('cities')),
            TernaryFilter::make('fias_id')->label('Есть ФИАС ID')->nullable(),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
