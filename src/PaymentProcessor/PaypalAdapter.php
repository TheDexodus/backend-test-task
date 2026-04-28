<?php

declare(strict_types=1);

namespace App\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use Systemeio\TestForCandidates\PaymentProcessor\PaypalPaymentProcessor;

final readonly class PaypalAdapter implements PaymentProcessorInterface
{
    public function __construct(
        private PaypalPaymentProcessor $processor,
    ) {
    }

    public function name(): PaymentProcessorName
    {
        return PaymentProcessorName::PAYPAL;
    }

    public function pay(string $amount): void
    {
        // bcmul with scale 0 truncates fractional cents — calculator output is
        // already at 2-decimal scale, so no precision is lost in practice.
        $cents = (int) bcmul($amount, '100', 0);

        try {
            $this->processor->pay($cents);
        } catch (\Exception $e) {
            throw new PaymentFailedException($e->getMessage(), previous: $e);
        }
    }
}
