<?php

namespace App\Filament\Resources\Places\Tables;

use App\Enums\OsmType;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;

class PlacesTable
{
    /**
     * Настраивает колонки, фильтры и действия таблицы объектов.
     *
     * @param Table $table
     *
     * @return Table
     */
    public static function configure(Table $table): Table
    {
        return $table->columns([
            TextColumn::make('name')
                ->label('Название')
                ->placeholder('—')
                ->searchable()
                ->sortable()
                ->wrap()
                ->toggleable(),
            TextColumn::make('category.code')
                ->label('Категория')
                ->searchable()
                ->sortable()
                ->wrap()
                ->toggleable(),
            TextColumn::make('brand.name')
                ->label('Бренд')
                ->placeholder('—')
                ->searchable()
                ->sortable()
                ->wrap()
                ->toggleable(),
            TextColumn::make('address.full_address')
                ->label('Адрес')
                ->placeholder('—')
                ->searchable()
                ->wrap()
                ->toggleable(),
            TextColumn::make('osm_type')
                ->label('Тип OSM')
                ->formatStateUsing(fn (OsmType $state): string => $state->label())
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('osm_id')
                ->label('ID OSM')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
            IconColumn::make('is_active')->label('Активен')->boolean()->toggleable(),
            TextColumn::make('latitude')->label('Широта')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('longitude')->label('Долгота')
                ->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('updated_at')
                ->label('Обновлён')
                ->dateTime('d.m.Y H:i')
                ->sortable()
                ->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('place_category_id')
                ->label('Категория')
                ->relationship('category', 'code')
                ->searchable(),
            SelectFilter::make('brand_id')
                ->label('Бренд')
                ->relationship('brand', 'name')
                ->searchable(),
            SelectFilter::make('osm_type')
                ->label('Тип OSM')
                ->options(collect(OsmType::cases())->mapWithKeys(
                    fn (OsmType $type): array => [$type->value => $type->label()]
                )->all()),
            TernaryFilter::make('is_active')->label('Активен'),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple);
    }
}
