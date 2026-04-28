<?php

declare(strict_types=1);

namespace App\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PaymentProcessorRegistry
{
    /** @var array<string, PaymentProcessorInterface> */
    private array $byName;

    /**
     * @param iterable<PaymentProcessorInterface> $processors
     */
    public function __construct(
        #[AutowireIterator('app.payment_processor')]
        iterable $processors,
    ) {
        $byName = [];
        foreach ($processors as $processor) {
            $byName[$processor->name()->value] = $processor;
        }
        $this->byName = $byName;
    }

    public function get(PaymentProcessorName $name): PaymentProcessorInterface
    {
        return $this->byName[$name->value]
            ?? throw new \LogicException(\sprintf('No payment processor registered for "%s".', $name->value));
    }
}
