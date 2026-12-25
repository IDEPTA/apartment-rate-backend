<?php

namespace App\Filament\Resources\Districts;

use App\Filament\Resources\Districts\Pages\CreateDistrict;
use App\Filament\Resources\Districts\Pages\EditDistrict;
use App\Filament\Resources\Districts\Pages\ListDistricts;
use App\Filament\Resources\Districts\Pages\ViewDistrict;
use App\Filament\Resources\Districts\Schemas\DistrictForm;
use App\Filament\Resources\Districts\Schemas\DistrictInfolist;
use App\Filament\Resources\Districts\Tables\DistrictsTable;
use App\Modules\Address\Models\City;
use App\Modules\Address\Models\District;
use App\Modules\Address\Models\Region;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

class DistrictResource extends Resource
{
    protected static ?string $model = District::class;

    protected static string|UnitEnum|null $navigationGroup = 'География';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'район';

    protected static ?string $pluralModelLabel = 'Районы';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return DistrictForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return DistrictInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return DistrictsTable::configure($table)->paginated(false)->records(function (ListDistricts $livewire): array {
            $query = $livewire->getFilteredSortedTableQuery()->limit(25);
            $version = Redis::get('housing:version');
            $filters = md5(serialize([$query->toSql(), $query->getBindings(), array_keys($query->getEagerLoads())]));
            $key = "housing:districts:top25:{$version}:{$filters}";

            $cached = Redis::get($key);
            if (is_string($cached)) {
                return unserialize($cached, ['allowed_classes' => [District::class, City::class, Region::class]]);
            }

            $records = $query->get()->keyBy('id')->all();
            Redis::setex($key, 300, serialize($records));

            return $records;
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDistricts::route('/'),
            'create' => CreateDistrict::route('/create'),
            'view' => ViewDistrict::route('/{record}'),
            'edit' => EditDistrict::route('/{record}/edit'),
        ];
    }
}
