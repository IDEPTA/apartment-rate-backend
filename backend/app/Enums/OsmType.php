<?php

namespace App\Enums;

enum OsmType: string
{
    case Node = 'node';
    case Way = 'way';
    case Relation = 'relation';

    public function label(): string
    {
        return match ($this) {
            self::Node => 'Точка',
            self::Way => 'Линия',
            self::Relation => 'Отношение',
        };
    }
}
