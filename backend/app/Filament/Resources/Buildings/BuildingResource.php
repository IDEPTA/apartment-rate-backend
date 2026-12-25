<?php

namespace App\Filament\Resources\Buildings;

use App\Filament\Resources\Buildings\Pages\CreateBuilding;
use App\Filament\Resources\Buildings\Pages\EditBuilding;
use App\Filament\Resources\Buildings\Pages\ListBuildings;
use App\Filament\Resources\Buildings\Pages\ViewBuilding;
use App\Filament\Resources\Buildings\Schemas\BuildingForm;
use App\Filament\Resources\Buildings\Schemas\BuildingInfolist;
use App\Filament\Resources\Buildings\Tables\BuildingsTable;
use App\Modules\Address\Models\Address;
use App\Modules\Building\Models\Building;
use App\Modules\Building\Models\ManagementCompany;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

class BuildingResource extends Resource
{
    protected static ?string $model = Building::class;

    protected static string|UnitEnum|null $navigationGroup = 'Жилой фонд';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'дом';

    protected static ?string $pluralModelLabel = 'Дома';

    protected static ?string $recordTitleAttribute = 'gis_id';

    public static function form(Schema $schema): Schema
    {
        return BuildingForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return BuildingInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BuildingsTable::configure($table)->paginated(false)
            ->records(function (ListBuildings $livewire): array {
                $query = $livewire->getFilteredSortedTableQuery()->limit(25);
                $version = Redis::get('housing:version');
                $filters = md5(serialize([$query->toSql(), $query->getBindings(), array_keys($query->getEagerLoads())]));
                $key = "housing:buildings:top25:{$version}:{$filters}";

                $cached = Redis::get($key);
                if (is_string($cached)) {
                    return unserialize($cached, ['allowed_classes' => [Building::class, Address::class, ManagementCompany::class]]);
                }

                $records = $query->get()->keyBy('id')->all();
                Redis::setex($key, 300, serialize($records));

                return $records;
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBuildings::route('/'),
            'create' => CreateBuilding::route('/create'),
            'view' => ViewBuilding::route('/{record}'),
            'edit' => EditBuilding::route('/{record}/edit'),
        ];
    }
}
