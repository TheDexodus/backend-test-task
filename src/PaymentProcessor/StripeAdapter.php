<?php

declare(strict_types=1);

namespace App\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use Systemeio\TestForCandidates\PaymentProcessor\StripePaymentProcessor;

final readonly class StripeAdapter implements PaymentProcessorInterface
{
    public function __construct(
        private StripePaymentProcessor $processor,
    ) {
    }

    public function name(): PaymentProcessorName
    {
        return PaymentProcessorName::STRIPE;
    }

    public function pay(string $amount): void
    {
        if (!$this->processor->processPayment((float) $amount)) {
            throw new PaymentFailedException(\sprintf('Stripe rejected payment of %s.', $amount));
        }
    }
}
