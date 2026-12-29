<?php

namespace App\Filament\Resources\Buildings\Tables;

use App\Modules\Building\Models\Building;
use App\Modules\Building\Models\ManagementCompany;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Enums\PaginationMode;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Redis;

class BuildingsTable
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
            TextColumn::make('address.full_address')->label('Адрес')->searchable()->wrap()->sortable(),
            TextColumn::make('type')->label('Тип дома')->sortable()->toggleable(),
            TextColumn::make('managementCompany.name')->label('Управляющая компания')->searchable()->sortable()->toggleable(),
            TextColumn::make('cadastral_number')->label('Кадастровый номер')->searchable()->sortable()->toggleable(),
            TextColumn::make('total_area')->label('Общая площадь, м²')->numeric(decimalPlaces: 2)->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('condition')->label('Состояние')->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('last_synced_at')->label('Обновлено из ГИС ЖКХ')->dateTime('d.m.Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
        ])->filters([
            SelectFilter::make('type')->label('Тип дома')->options(function (): array {
                $key = 'housing:building-types:'.Redis::get('housing:version');
                $cached = Redis::get($key);
                if (is_string($cached)) {
                    return json_decode($cached, true, flags: JSON_THROW_ON_ERROR);
                }

                $types = Building::query()->distinct()->orderBy('type')->pluck('type', 'type')->all();
                Redis::setex($key, 300, json_encode($types, JSON_THROW_ON_ERROR));

                return $types;
            }),
            SelectFilter::make('management_company_id')->label('Управляющая компания')->relationship('managementCompany', 'ogrn')->getOptionLabelFromRecordUsing(fn (ManagementCompany $record): string => trim($record->name.' '.$record->ogrn))->searchable(['name', 'ogrn']),
            TernaryFilter::make('has_management_company')
                ->label('Есть управляющая компания')
                ->attribute('management_company_id')
                ->nullable(),
        ])->recordActions([
            ViewAction::make()->label('Просмотр'),
            EditAction::make()->label('Изменить'),
        ])->paginationPageOptions([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->paginationMode(PaginationMode::Simple);
    }
}
