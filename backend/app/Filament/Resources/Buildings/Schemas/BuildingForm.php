<?php

namespace App\Filament\Resources\Buildings\Schemas;

use App\Modules\Building\Models\ManagementCompany;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class BuildingForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('address_id')->label('Адрес')->relationship('address', 'full_address')->searchable()->required(),
            Select::make('management_company_id')
                ->label('Управляющая компания')
                ->relationship('managementCompany', 'ogrn')
                ->getOptionLabelFromRecordUsing(fn (ManagementCompany $record): string => trim($record->name.' '.$record->ogrn))
                ->searchable(['name', 'ogrn']),
            TextInput::make('gis_id')->label('ID дома в ГИС ЖКХ')->required()->uuid()->unique(ignoreRecord: true),
            TextInput::make('type')->label('Тип дома')->required()->maxLength(100),
            TextInput::make('condition')->label('Состояние')->maxLength(100),
            TextInput::make('management_method')->label('Способ управления')->maxLength(255),
            TextInput::make('cadastral_number')->label('Кадастровый номер'),
            TextInput::make('total_area')->label('Общая площадь, м²')->numeric()->minValue(0)->step(0.0001),
            TextInput::make('living_area')->label('Жилая площадь, м²')->numeric()->minValue(0)->step(0.0001),
            TextInput::make('dormitory_type')->label('Тип общежития')->maxLength(255),
            Select::make('is_regional_dormitory')->label('Региональное общежитие')->options([1 => 'Да', 0 => 'Нет'])->placeholder('Неизвестно'),
            Select::make('is_municipal_dormitory')->label('Муниципальное общежитие')->options([1 => 'Да', 0 => 'Нет'])->placeholder('Неизвестно'),
        ]);
    }
}
