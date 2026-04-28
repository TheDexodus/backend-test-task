<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Dto\PriceQuote;
use App\Entity\Coupon;
use App\Entity\Product;
use App\Entity\ProductPurchase;
use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use App\PaymentProcessor\PaymentProcessorInterface;
use App\PaymentProcessor\PaymentProcessorRegistry;
use App\Service\ProductPriceCalculator;
use App\Service\PurchaseService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class PurchaseServiceTest extends TestCase
{
    private ProductPriceCalculator&MockObject $calculator;
    private PaymentProcessorInterface&MockObject $processor;
    private PaymentProcessorRegistry&MockObject $registry;
    private EntityManagerInterface&MockObject $entityManager;
    private PurchaseService $service;

    protected function setUp(): void
    {
        $this->calculator = $this->createMock(ProductPriceCalculator::class);
        $this->processor = $this->createMock(PaymentProcessorInterface::class);
        $this->registry = $this->createMock(PaymentProcessorRegistry::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->service = new PurchaseService($this->calculator, $this->registry, $this->entityManager);
    }

    public function testPurchasePersistsAndReturnsPurchase(): void
    {
        $product = (new Product())->setName('Iphone')->setPrice('100.00');
        $coupon = (new Coupon())->setCode('D15');
        $quote = new PriceQuote($product, $coupon, '116.56');

        $this->calculator
            ->expects(self::once())
            ->method('quote')
            ->with(1, 'D15', 'DE123456789')
            ->willReturn($quote);

        $this->registry
            ->expects(self::once())
            ->method('get')
            ->with(PaymentProcessorName::PAYPAL)
            ->willReturn($this->processor);

        $this->processor
            ->expects(self::once())
            ->method('pay')
            ->with('116.56');

        $persisted = null;
        $this->entityManager
            ->expects(self::once())
            ->method('persist')
            ->with(self::callback(static function (ProductPurchase $p) use (&$persisted): bool {
                $persisted = $p;

                return true;
            }));
        $this->entityManager->expects(self::once())->method('flush');

        $purchase = $this->service->purchase(1, 'D15', 'DE123456789', PaymentProcessorName::PAYPAL);

        self::assertSame($persisted, $purchase);
        self::assertSame($product, $purchase->getProduct());
        self::assertSame($coupon, $purchase->getCoupon());
        self::assertSame('DE123456789', $purchase->getTaxNumber());
        self::assertSame('paypal', $purchase->getPaymentProcessor());
        self::assertSame('116.56', $purchase->getTotalPrice());
    }

    public function testPaymentFailureSkipsPersistence(): void
    {
        $quote = new PriceQuote(
            (new Product())->setName('Iphone')->setPrice('100.00'),
            null,
            '124.00',
        );

        $this->calculator->expects(self::once())->method('quote')->willReturn($quote);
        $this->registry->expects(self::once())->method('get')->willReturn($this->processor);
        $this->processor->expects(self::once())->method('pay')->willThrowException(new PaymentFailedException('boom'));

        $this->entityManager->expects(self::never())->method('persist');
        $this->entityManager->expects(self::never())->method('flush');

        $this->expectException(PaymentFailedException::class);

        $this->service->purchase(1, null, 'GR123456789', PaymentProcessorName::STRIPE);
    }
}
