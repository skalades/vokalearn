<?php

namespace App\Enums;

enum ExamType: string
{
    case Kuis = 'kuis';
    case Asts = 'asts';
    case Asas = 'asas';
    case Ukk = 'ukk';
    case Remedial = 'remedial';
    case Pts = 'pts';
    case Pas = 'pas';

    public function label(): string
    {
        return match ($this) {
            self::Kuis => 'Kuis / Sumatif',
            self::Asts => 'ASTS',
            self::Asas => 'ASAS',
            self::Ukk => 'UKK',
            self::Remedial => 'Remedial',
            self::Pts => 'PTS / ASTS',
            self::Pas => 'PAS / ASAS',
        };
    }
}
