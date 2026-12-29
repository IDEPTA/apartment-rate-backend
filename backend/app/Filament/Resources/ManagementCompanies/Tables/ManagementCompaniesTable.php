<?php

namespace App\Filament\Resources\ManagementCompanies\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ManagementCompaniesTable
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
            TextColumn::make('name')->label('Название')->searchable()->sortable()->wrap(),
            TextColumn::make('ogrn')->label('ОГРН')->searchable()->sortable()->toggleable(),
            TextColumn::make('kpp')->label('КПП')->searchable()->sortable()->toggleable(),
            TextColumn::make('buildings_count')->label('Дома')->counts('buildings')->sortable()->toggleable(),
            TextColumn::make('updated_at')->label('Обновлена')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            Filter::make('has_buildings')->label('С домами в управлении')->query(fn (Builder $query): Builder => $query->has('buildings')),
            TernaryFilter::make('kpp')->label('Есть КПП')->nullable(),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25);
    }
}
