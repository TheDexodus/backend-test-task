<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Validator\Constraint\ValidTaxNumber;
use Symfony\Component\Validator\Constraints as Assert;

final class CalculatePriceRequest
{
    public function __construct(
        #[Assert\NotNull, Assert\Positive]
        public readonly int $product,
        #[Assert\NotBlank, ValidTaxNumber]
        public readonly string $taxNumber,
        #[Assert\Length(max: 64)]
        public readonly ?string $couponCode = null,
    ) {
    }
}
