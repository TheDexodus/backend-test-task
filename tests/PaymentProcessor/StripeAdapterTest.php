<?php

declare(strict_types=1);

namespace App\Tests\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use App\PaymentProcessor\StripeAdapter;
use PHPUnit\Framework\TestCase;
use Systemeio\TestForCandidates\PaymentProcessor\StripePaymentProcessor;

final class StripeAdapterTest extends TestCase
{
    public function testNameReturnsStripe(): void
    {
        $adapter = new StripeAdapter(new StripePaymentProcessor());

        self::assertSame(PaymentProcessorName::STRIPE, $adapter->name());
    }

    public function testPayPassesFloatAmountToProcessor(): void
    {
        $processor = $this->createMock(StripePaymentProcessor::class);
        $processor->expects(self::once())
            ->method('processPayment')
            ->with(116.56)
            ->willReturn(true);

        (new StripeAdapter($processor))->pay('116.56');
    }

    public function testPayThrowsPaymentFailedWhenProcessorRejects(): void
    {
        $processor = $this->createMock(StripePaymentProcessor::class);
        $processor->expects(self::once())
            ->method('processPayment')
            ->willReturn(false);

        $this->expectException(PaymentFailedException::class);

        (new StripeAdapter($processor))->pay('50.00');
    }
}
