<?php

namespace App\Filament\Resources\ManagementCompanies\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManagementCompanyForm
{
    /**
     * Формирует форму редактирования управляющей компании.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Сведения о компании')
                ->icon(Heroicon::OutlinedBuildingOffice)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('name')
                        ->label('Название')
                        ->columnSpanFull(),
                    TextInput::make('ogrn')
                        ->label('ОГРН')
                        ->required()
                        ->regex('/^\d{13}(?:\d{2})?$/D')
                        ->unique(ignoreRecord: true),
                    TextInput::make('kpp')
                        ->label('КПП')
                        ->regex('/^\d{9}$/D'),
                ]),
        ]);
    }
}
