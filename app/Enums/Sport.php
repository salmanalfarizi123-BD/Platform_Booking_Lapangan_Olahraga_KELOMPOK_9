<?php

namespace App\Enums;

enum Sport: string
{
    case Futsal = 'futsal';
    case Badminton = 'badminton';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function surfaces(): array
    {
        return match ($this) {
            self::Futsal => ['Vinyl', 'Sintetis', 'Interlock', 'Parquet'],
            self::Badminton => ['Karpet Vinyl', 'Parquet', 'Kayu', 'Beton'],
        };
    }
}
