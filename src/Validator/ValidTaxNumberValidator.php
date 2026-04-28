<?php

declare(strict_types=1);

namespace App\Validator;

use App\Enum\Country;
use App\Validator\Constraint\ValidTaxNumber;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

final class ValidTaxNumberValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidTaxNumber) {
            throw new UnexpectedTypeException($constraint, ValidTaxNumber::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        if (!\is_string($value)) {
            throw new UnexpectedValueException($value, 'string');
        }

        $code = substr($value, 0, 2);
        $country = Country::tryFrom($code);

        if (null === $country) {
            $this->context->buildViolation($constraint->unknownCountryMessage)
                ->setParameter('{{ code }}', $code)
                ->addViolation();

            return;
        }

        if (1 !== preg_match('/^'.$country->taxNumberPattern().'$/', $value)) {
            $this->context->buildViolation($constraint->invalidFormatMessage)
                ->setParameter('{{ country }}', $country->name)
                ->addViolation();
        }
    }
}
