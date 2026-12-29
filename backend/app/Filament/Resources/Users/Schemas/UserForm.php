<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\User;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class UserForm
{
    /**
     * Формирует форму редактирования пользователя.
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
                    TextInput::make('name')
                        ->label('Имя')
                        ->required()
                        ->maxLength(255),
                    TextInput::make('email')
                        ->label('Email')
                        ->email()
                        ->required()
                        ->maxLength(255)
                        ->unique(ignoreRecord: true),
                ]),
            Section::make('Безопасность')
                ->icon(Heroicon::OutlinedLockClosed)
                ->columns(['default' => 1])
                ->columnSpanFull()
                ->schema([
                    TextInput::make('password')
                        ->label('Пароль')
                        ->password()
                        ->minLength(8)
                        ->maxLength(72)
                        ->required(fn (?User $record): bool => $record === null)
                        ->afterStateHydrated(fn (TextInput $component) => $component->state(null))
                        ->dehydrated(fn (?string $state): bool => filled($state)),
                ]),
        ]);
    }
}
