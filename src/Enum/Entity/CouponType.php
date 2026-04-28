<?php

declare(strict_types=1);

namespace App\Enum\Entity;

enum CouponType: string
{
    case FIXED = 'fixed';
    case PERCENT = 'percent';
}
