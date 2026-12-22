<?php

namespace App\Enums;

enum CityType: string
{
    case City = 'city';
    case Settlement = 'settlement';
    case Selo = 'selo';
    case Village = 'village';
    case Khutor = 'khutor';
    case Stanitsa = 'stanitsa';
    case Sloboda = 'sloboda';
    case WorkersSettlement = 'workers_settlement';
    case UrbanTypeSettlement = 'urban_type_settlement';
    case Aul = 'aul';

    public function label(): string
    {
        return match ($this) {
            self::City => 'Город',
            self::Settlement => 'Посёлок',
            self::Selo => 'Село',
            self::Village => 'Деревня',
            self::Khutor => 'Хутор',
            self::Stanitsa => 'Станица',
            self::Sloboda => 'Слобода',
            self::WorkersSettlement => 'Рабочий посёлок',
            self::UrbanTypeSettlement => 'Посёлок городского типа',
            self::Aul => 'Аул',
        };
    }
}
