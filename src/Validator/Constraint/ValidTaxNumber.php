<?php

declare(strict_types=1);

namespace App\Validator\Constraint;

use App\Validator\ValidTaxNumberValidator;
use Symfony\Component\Validator\Constraint;

#[\Attribute(\Attribute::TARGET_PROPERTY | \Attribute::TARGET_PARAMETER)]
final class ValidTaxNumber extends Constraint
{
    public function __construct(
        public string $invalidFormatMessage = 'Tax number does not match format for {{ country }}.',
        public string $unknownCountryMessage = 'Unknown country code "{{ code }}" in tax number.',
        ?array $groups = null,
        mixed $payload = null,
    ) {
        parent::__construct(null, $groups, $payload);
    }

    public function validatedBy(): string
    {
        return ValidTaxNumberValidator::class;
    }
}
