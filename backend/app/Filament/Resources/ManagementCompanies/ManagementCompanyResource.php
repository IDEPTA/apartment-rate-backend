<?php

namespace App\Filament\Resources\ManagementCompanies;

use App\Filament\Resources\ManagementCompanies\Pages\CreateManagementCompany;
use App\Filament\Resources\ManagementCompanies\Pages\EditManagementCompany;
use App\Filament\Resources\ManagementCompanies\Pages\ListManagementCompanies;
use App\Filament\Resources\ManagementCompanies\Pages\ViewManagementCompany;
use App\Filament\Resources\ManagementCompanies\Schemas\ManagementCompanyForm;
use App\Filament\Resources\ManagementCompanies\Schemas\ManagementCompanyInfolist;
use App\Filament\Resources\ManagementCompanies\Tables\ManagementCompaniesTable;
use App\Modules\Building\Models\ManagementCompany;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ManagementCompanyResource extends Resource
{
    protected static ?string $model = ManagementCompany::class;

    protected static string|UnitEnum|null $navigationGroup = 'Жилой фонд';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'управляющая компания';

    protected static ?string $pluralModelLabel = 'Управляющие компании';

    protected static ?string $recordTitleAttribute = 'ogrn';

    public static function form(Schema $schema): Schema
    {
        return ManagementCompanyForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ManagementCompanyInfolist::configure($schema);
    }

    /**
     * Настраивает таблицу ресурса.
     *
     * @param Table $table
     *
     * @return Table
     */
    public static function table(Table $table): Table
    {
        return ManagementCompaniesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListManagementCompanies::route('/'),
            'create' => CreateManagementCompany::route('/create'),
            'view' => ViewManagementCompany::route('/{record}'),
            'edit' => EditManagementCompany::route('/{record}/edit'),
        ];
    }
}
