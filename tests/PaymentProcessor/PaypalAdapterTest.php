<?php

declare(strict_types=1);

namespace App\Tests\PaymentProcessor;

use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use App\PaymentProcessor\PaypalAdapter;
use PHPUnit\Framework\TestCase;
use Systemeio\TestForCandidates\PaymentProcessor\PaypalPaymentProcessor;

final class PaypalAdapterTest extends TestCase
{
    public function testNameReturnsPaypal(): void
    {
        $adapter = new PaypalAdapter(new PaypalPaymentProcessor());

        self::assertSame(PaymentProcessorName::PAYPAL, $adapter->name());
    }

    public function testPayConvertsAmountToCents(): void
    {
        $processor = $this->createMock(PaypalPaymentProcessor::class);
        $processor->expects(self::once())
            ->method('pay')
            ->with(11656);

        (new PaypalAdapter($processor))->pay('116.56');
    }

    public function testPayWrapsProcessorExceptionAsPaymentFailed(): void
    {
        $processor = $this->createMock(PaypalPaymentProcessor::class);
        $processor->expects(self::once())
            ->method('pay')
            ->willThrowException(new \Exception('Too high price'));

        $this->expectException(PaymentFailedException::class);
        $this->expectExceptionMessage('Too high price');

        (new PaypalAdapter($processor))->pay('999999.00');
    }
}
