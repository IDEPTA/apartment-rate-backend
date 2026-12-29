<?php

namespace App\Filament\Resources\ManagementCompanies\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class ManagementCompanyInfolist
{
    /**
     * Формирует карточку управляющей компании.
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
                    TextEntry::make('name')
                        ->label('Название')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->columnSpanFull()
                        ->placeholder('Не указано'),
                    TextEntry::make('ogrn')
                        ->label('ОГРН')
                        ->copyable()
                        ->placeholder('—'),
                    TextEntry::make('kpp')
                        ->label('КПП')
                        ->copyable()
                        ->placeholder('—'),
                ]),
        ]);
    }
}
