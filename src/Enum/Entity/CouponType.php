<?php

namespace App\Enum\Entity;

enum CouponType: string
{
    case FIXED = 'fixed';
    case PERCENT = 'percent';
}
