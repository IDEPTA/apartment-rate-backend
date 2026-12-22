<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('name')->label('Имя'),
            TextEntry::make('email')->label('Email'),
            TextEntry::make('email_verified_at')->label('Почта подтверждена')->dateTime('d.m.Y H:i')->placeholder('Нет'),
        ]);
    }
}
