<?php

namespace App\Filament\Resources\Buildings\Schemas;

use App\Modules\Building\Models\ManagementCompany;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class BuildingForm
{
    /**
     * Формирует форму редактирования дома.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Основные сведения')
                ->icon(Heroicon::OutlinedBuildingOffice2)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    Select::make('address_id')
                        ->label('Адрес')
                        ->relationship('address', 'full_address')
                        ->searchable()
                        ->required()
                        ->columnSpanFull(),
                    TextInput::make('type')
                        ->label('Тип дома')
                        ->required()
                        ->maxLength(100),
                    TextInput::make('condition')
                        ->label('Состояние')
                        ->maxLength(100),
                ]),
            Section::make('Управление')
                ->icon(Heroicon::OutlinedBuildingOffice)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    Select::make('management_company_id')
                        ->label('Управляющая компания')
                        ->relationship('managementCompany', 'ogrn')
                        ->getOptionLabelFromRecordUsing(fn (ManagementCompany $record): string => trim($record->name.' '.$record->ogrn))
                        ->searchable(['name', 'ogrn']),
                    TextInput::make('management_method')
                        ->label('Способ управления')
                        ->maxLength(255),
                ]),
            Section::make('Площадь')
                ->icon(Heroicon::OutlinedSquare3Stack3d)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextInput::make('total_area')
                        ->label('Общая площадь, м²')
                        ->numeric()
                        ->minValue(0)
                        ->step(0.0001),
                    TextInput::make('living_area')
                        ->label('Жилая площадь, м²')
                        ->numeric()
                        ->minValue(0)
                        ->step(0.0001),
                ]),
            Section::make('Общежитие')
                ->icon(Heroicon::OutlinedHomeModern)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpan(['default' => 'full', 'lg' => 1])
                ->schema([
                    TextInput::make('dormitory_type')
                        ->label('Тип общежития')
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Select::make('is_regional_dormitory')
                        ->label('Региональное общежитие')
                        ->options([1 => 'Да', 0 => 'Нет'])
                        ->placeholder('Неизвестно'),
                    Select::make('is_municipal_dormitory')
                        ->label('Муниципальное общежитие')
                        ->options([1 => 'Да', 0 => 'Нет'])
                        ->placeholder('Неизвестно'),
                ]),
            Section::make('Служебные сведения')
                ->icon(Heroicon::OutlinedIdentification)
                ->compact()
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('gis_id')
                        ->label('ID дома в ГИС ЖКХ')
                        ->required()
                        ->uuid()
                        ->unique(ignoreRecord: true),
                    TextInput::make('cadastral_number')
                        ->label('Кадастровый номер'),
                ]),
        ]);
    }
}
