<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Entity\Product;
use App\Entity\ProductPurchase;
use App\Enum\PaymentProcessorName;
use App\Exception\PaymentFailedException;
use App\Service\PurchaseService;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PurchaseEndpointTest extends WebTestCase
{
    private KernelBrowser $client;
    private PurchaseService&MockObject $purchaseService;

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->purchaseService = $this->createMock(PurchaseService::class);

        self::getContainer()->set(PurchaseService::class, $this->purchaseService);
    }

    public function testReturns200WithPurchaseSummary(): void
    {
        $purchase = $this->makePurchase(42, '116.56');

        $this->purchaseService
            ->expects(self::once())
            ->method('purchase')
            ->with(1, 'D15', 'IT12345678900', PaymentProcessorName::PAYPAL)
            ->willReturn($purchase);

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'IT12345678900',
            'couponCode' => 'D15',
            'paymentProcessor' => 'paypal',
        ]);

        self::assertResponseIsSuccessful();
        self::assertSame(
            ['id' => 42, 'price' => '116.56'],
            json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR),
        );
    }

    public function testCouponCodeIsOptional(): void
    {
        $this->purchaseService
            ->expects(self::once())
            ->method('purchase')
            ->with(1, null, 'GR123456789', PaymentProcessorName::STRIPE)
            ->willReturn($this->makePurchase(7, '124.00'));

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'GR123456789',
            'paymentProcessor' => 'stripe',
        ]);

        self::assertResponseIsSuccessful();
    }

    public function testReturns422OnUnknownPaymentProcessor(): void
    {
        $this->purchaseService->expects(self::never())->method('purchase');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'DE123456789',
            'paymentProcessor' => 'bitcoin',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422WhenPaymentProcessorMissing(): void
    {
        $this->purchaseService->expects(self::never())->method('purchase');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'DE123456789',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422OnInvalidTaxNumber(): void
    {
        $this->purchaseService->expects(self::never())->method('purchase');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'ZZ',
            'paymentProcessor' => 'paypal',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422WhenPaymentFails(): void
    {
        $this->purchaseService
            ->expects(self::once())
            ->method('purchase')
            ->willThrowException(new PaymentFailedException('Stripe rejected payment of 50.00.'));

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'DE123456789',
            'paymentProcessor' => 'stripe',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns405OnGet(): void
    {
        $this->purchaseService->expects(self::never())->method('purchase');

        $this->client->request('GET', '/purchase');

        self::assertResponseStatusCodeSame(405);
    }

    /** @param array<string, mixed> $payload */
    private function postJson(array $payload): void
    {
        $this->client->request(
            'POST',
            '/purchase',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, \JSON_THROW_ON_ERROR),
        );
    }

    private function makePurchase(int $id, string $totalPrice): ProductPurchase
    {
        $product = (new Product())->setName('Iphone')->setPrice('100.00');
        $purchase = (new ProductPurchase())
            ->setProduct($product)
            ->setTaxNumber('IT12345678900')
            ->setPaymentProcessor('paypal')
            ->setTotalPrice($totalPrice);

        $reflection = new \ReflectionProperty(ProductPurchase::class, 'id');
        $reflection->setValue($purchase, $id);

        return $purchase;
    }
}
