<?php

declare(strict_types=1);

namespace App\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;

interface PaymentProcessorInterface
{
    public function name(): PaymentProcessorName;

    /**
     * @param numeric-string $amount payment amount in major currency units (e.g. EUR)
     *
     * @throws PaymentFailedException
     */
    public function pay(string $amount): void;
}
