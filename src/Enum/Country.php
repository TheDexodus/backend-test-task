<?php

declare(strict_types=1);

namespace App\Enum;

enum Country: string
{
    case GERMANY = 'DE';
    case ITALY = 'IT';
    case FRANCE = 'FR';
    case GREECE = 'GR';

    /** @return numeric-string */
    public function vatRate(): string
    {
        return match ($this) {
            self::GERMANY => '0.19',
            self::ITALY => '0.22',
            self::FRANCE => '0.20',
            self::GREECE => '0.24',
        };
    }

    public function taxNumberPattern(): string
    {
        return match ($this) {
            self::GERMANY => 'DE\d{9}',
            self::GREECE => 'GR\d{9}',
            self::ITALY => 'IT\d{11}',
            self::FRANCE => 'FR[A-Z]{2}\d{9}',
        };
    }
}
