<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Enums\TextSize;
use Filament\Support\Icons\Heroicon;

class UserInfolist
{
    /**
     * Формирует карточку пользователя.
     *
     * @param Schema $schema
     *
     * @return Schema
     */
    public static function configure(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 2])->components([
            Section::make('Учётная запись')
                ->icon(Heroicon::OutlinedUserCircle)
                ->columns(['default' => 1, 'sm' => 2, 'xl' => 2])
                ->columnSpanFull()
                ->schema([
                    TextEntry::make('name')
                        ->label('Имя')
                        ->size(TextSize::Large)
                        ->weight(FontWeight::SemiBold)
                        ->wrap()
                        ->columnSpanFull()
                        ->placeholder('—'),
                    TextEntry::make('email')
                        ->label('Email')
                        ->copyable()
                        ->wrap()
                        ->placeholder('—'),
                    TextEntry::make('email_verified_at')
                        ->label('Почта подтверждена')
                        ->dateTime('d.m.Y H:i')
                        ->placeholder('Нет')
                        ->badge()
                        ->color('success'),
                ]),
        ]);
    }
}
