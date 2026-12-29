<?php

namespace App\Filament\Resources\Places;

use App\Filament\Resources\Places\Pages\EditPlace;
use App\Filament\Resources\Places\Pages\ListPlaces;
use App\Filament\Resources\Places\Pages\ViewPlace;
use App\Filament\Resources\Places\Schemas\PlaceForm;
use App\Filament\Resources\Places\Schemas\PlaceInfolist;
use App\Filament\Resources\Places\Tables\PlacesTable;
use App\Modules\Place\Models\Place;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class PlaceResource extends Resource
{
    protected static ?string $model = Place::class;

    protected static string|UnitEnum|null $navigationGroup = 'OSM';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'объект';

    protected static ?string $pluralModelLabel = 'Объекты';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Получает объекты с координатами их географической точки.
     *
     * @return Builder
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select('places.*')
            ->selectRaw(
                'ST_Y(places.location::geometry) AS latitude, '
                .'ST_X(places.location::geometry) AS longitude'
            );
    }

    /**
     * Формирует схему редактирования объекта.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function form(Schema $schema): Schema
    {
        return PlaceForm::configure($schema);
    }

    /**
     * Формирует схему просмотра объекта.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function infolist(Schema $schema): Schema
    {
        return PlaceInfolist::configure($schema);
    }

    /**
     * Настраивает таблицу объектов.
     *
     * @param Table $table
     *
     * @return Table
     */
    public static function table(Table $table): Table
    {
        return PlacesTable::configure($table);
    }

    /**
     * Запрещает ручное создание импортируемых объектов.
     *
     * @return bool
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Запрещает удаление импортируемого объекта.
     *
     * @param Model $record
     *
     * @return bool
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Запрещает массовое удаление объектов.
     *
     * @return bool
     */
    public static function canDeleteAny(): bool
    {
        return false;
    }

    /**
     * Регистрирует страницы просмотра и редактирования объектов.
     *
     * @return array
     */
    public static function getPages(): array
    {
        return [
            'index' => ListPlaces::route('/'),
            'view' => ViewPlace::route('/{record}'),
            'edit' => EditPlace::route('/{record}/edit'),
        ];
    }
}
