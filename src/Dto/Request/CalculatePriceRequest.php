<?php

declare(strict_types=1);

namespace App\Dto\Request;

use App\Validator\Constraint\ValidTaxNumber;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CalculatePriceRequest
{
    public function __construct(
        #[Assert\NotNull, Assert\Positive]
        public int $product,
        #[Assert\NotBlank, ValidTaxNumber]
        public string $taxNumber,
        #[Assert\Length(max: 64)]
        public ?string $couponCode = null,
    ) {
    }
}
