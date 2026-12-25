<?php

namespace App\Filament\Resources\Cities;

use App\Filament\Resources\Cities\Pages\CreateCity;
use App\Filament\Resources\Cities\Pages\EditCity;
use App\Filament\Resources\Cities\Pages\ListCities;
use App\Filament\Resources\Cities\Pages\ViewCity;
use App\Filament\Resources\Cities\Schemas\CityForm;
use App\Filament\Resources\Cities\Schemas\CityInfolist;
use App\Filament\Resources\Cities\Tables\CitiesTable;
use App\Modules\Address\Models\City;
use App\Modules\Address\Models\Region;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

class CityResource extends Resource
{
    protected static ?string $model = City::class;

    protected static string|UnitEnum|null $navigationGroup = 'География';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'населённый пункт';

    protected static ?string $pluralModelLabel = 'Населённые пункты';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return CityForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CityInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CitiesTable::configure($table)->paginated(false)->records(function (ListCities $livewire): array {
            $query = $livewire->getFilteredSortedTableQuery()->limit(25);
            $version = Redis::get('housing:version');
            $filters = md5(serialize([$query->toSql(), $query->getBindings(), array_keys($query->getEagerLoads())]));
            $key = "housing:cities:top25:{$version}:{$filters}";

            $cached = Redis::get($key);
            if (is_string($cached)) {
                return unserialize($cached, ['allowed_classes' => [City::class, Region::class]]);
            }

            $records = $query->get()->keyBy('id')->all();
            Redis::setex($key, 300, serialize($records));

            return $records;
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCities::route('/'),
            'create' => CreateCity::route('/create'),
            'view' => ViewCity::route('/{record}'),
            'edit' => EditCity::route('/{record}/edit'),
        ];
    }
}
