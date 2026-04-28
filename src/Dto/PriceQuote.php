<?php

declare(strict_types=1);

namespace App\Dto;

use App\Entity\Coupon;
use App\Entity\Product;

final readonly class PriceQuote
{
    /**
     * @param numeric-string $totalPrice
     */
    public function __construct(
        public Product $product,
        public ?Coupon $coupon,
        public string $totalPrice,
    ) {
    }
}
