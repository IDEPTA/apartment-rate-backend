<?php

namespace App\Filament\Resources\Addresses;

use App\Filament\Resources\Addresses\Pages\CreateAddress;
use App\Filament\Resources\Addresses\Pages\EditAddress;
use App\Filament\Resources\Addresses\Pages\ListAddresses;
use App\Filament\Resources\Addresses\Pages\ViewAddress;
use App\Filament\Resources\Addresses\Schemas\AddressForm;
use App\Filament\Resources\Addresses\Schemas\AddressInfolist;
use App\Filament\Resources\Addresses\Tables\AddressesTable;
use App\Modules\Address\Models\Address;
use App\Modules\Address\Models\City;
use App\Modules\Address\Models\District;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Redis;
use UnitEnum;

class AddressResource extends Resource
{
    protected static ?string $model = Address::class;

    protected static string|UnitEnum|null $navigationGroup = 'География';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'адрес';

    protected static ?string $pluralModelLabel = 'Адреса';

    protected static ?string $recordTitleAttribute = 'full_address';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->select('addresses.*')
            ->selectRaw('ST_Y(addresses.location::geometry) AS latitude, ST_X(addresses.location::geometry) AS longitude');
    }

    public static function form(Schema $schema): Schema
    {
        return AddressForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return AddressInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AddressesTable::configure($table)->paginated(false)->records(function (ListAddresses $livewire): array {
            $query = $livewire->getFilteredSortedTableQuery()->limit(25);
            $version = Redis::get('housing:version');
            $filters = md5(serialize([$query->toSql(), $query->getBindings(), array_keys($query->getEagerLoads())]));
            $key = "housing:addresses:top25:{$version}:{$filters}";

            $cached = Redis::get($key);
            if (is_string($cached)) {
                return unserialize($cached, ['allowed_classes' => [Address::class, City::class, District::class]]);
            }

            $records = $query->get()->keyBy('id')->all();
            Redis::setex($key, 300, serialize($records));

            return $records;
        });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAddresses::route('/'),
            'create' => CreateAddress::route('/create'),
            'view' => ViewAddress::route('/{record}'),
            'edit' => EditAddress::route('/{record}/edit'),
        ];
    }
}
