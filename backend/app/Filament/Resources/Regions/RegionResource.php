<?php

namespace App\Filament\Resources\Regions;

use App\Filament\Resources\Regions\Pages\CreateRegion;
use App\Filament\Resources\Regions\Pages\EditRegion;
use App\Filament\Resources\Regions\Pages\ListRegions;
use App\Filament\Resources\Regions\Pages\ViewRegion;
use App\Filament\Resources\Regions\Schemas\RegionForm;
use App\Filament\Resources\Regions\Schemas\RegionInfolist;
use App\Filament\Resources\Regions\Tables\RegionsTable;
use App\Modules\Address\Models\Region;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

class RegionResource extends Resource
{
    protected static ?string $model = Region::class;

    protected static string|UnitEnum|null $navigationGroup = 'География';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'регион';

    protected static ?string $pluralModelLabel = 'Регионы';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return RegionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return RegionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return RegionsTable::configure($table)->paginated(false)->records(function (ListRegions $livewire): array {
            $query = $livewire->getFilteredSortedTableQuery()->limit(25);
            $version = Redis::get('housing:version');
            $filters = md5(serialize([$query->toSql(), $query->getBindings(), array_keys($query->getEagerLoads())]));
            $key = "housing:regions:top25:{$version}:{$filters}";

            $cached = Redis::get($key);
            if (is_string($cached)) {
                return unserialize($cached, ['allowed_classes' => [Region::class]]);
            }

            $records = $query->get()->keyBy('id')->all();
            Redis::setex($key, 300, serialize($records));

            return $records;
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRegions::route('/'),
            'create' => CreateRegion::route('/create'),
            'view' => ViewRegion::route('/{record}'),
            'edit' => EditRegion::route('/{record}/edit'),
        ];
    }
}
