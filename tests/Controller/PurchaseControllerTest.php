<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Service\ProductPriceCalculator;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use const JSON_THROW_ON_ERROR;

final class PurchaseControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private ProductPriceCalculator&MockObject $calculator;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->calculator = $this->createMock(ProductPriceCalculator::class);

        self::getContainer()->set(ProductPriceCalculator::class, $this->calculator);
    }

    public function testReturns200WithCalculatedPrice(): void
    {
        $this->calculator
            ->expects(self::once())
            ->method('calculatePrice')
            ->with(1, 'D15', 'DE123456789')
            ->willReturn('116.56');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'DE123456789',
            'couponCode' => 'D15',
        ]);

        self::assertResponseIsSuccessful();
        self::assertResponseHeaderSame('Content-Type', 'application/json');
        self::assertSame(
            ['price' => '116.56'],
            json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR),
        );
    }

    public function testCouponCodeIsOptional(): void
    {
        $this->calculator
            ->expects(self::once())
            ->method('calculatePrice')
            ->with(1, null, 'DE123456789')
            ->willReturn('119.00');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'DE123456789',
        ]);

        self::assertResponseIsSuccessful();
        $body = json_decode((string) $this->client->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame('119.00', $body['price']);
    }

    public function testReturns422OnInvalidTaxNumber(): void
    {
        $this->calculator->expects(self::never())->method('calculatePrice');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'XX1',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422OnFrTaxNumberWithLowercaseLetters(): void
    {
        $this->calculator->expects(self::never())->method('calculatePrice');

        $this->postJson([
            'product' => 1,
            'taxNumber' => 'FRab123456789',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422OnNonPositiveProduct(): void
    {
        $this->calculator->expects(self::never())->method('calculatePrice');

        $this->postJson([
            'product' => -1,
            'taxNumber' => 'DE123456789',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns422WhenProductFieldMissing(): void
    {
        $this->calculator->expects(self::never())->method('calculatePrice');

        $this->postJson(['taxNumber' => 'DE123456789']);

        self::assertResponseStatusCodeSame(422);
    }

    public function testPropagates422FromCalculator(): void
    {
        $this->calculator
            ->expects(self::once())
            ->method('calculatePrice')
            ->willThrowException(new UnprocessableEntityHttpException('Product with id 999 not found.'));

        $this->postJson([
            'product' => 999,
            'taxNumber' => 'DE123456789',
        ]);

        self::assertResponseStatusCodeSame(422);
    }

    public function testReturns405OnGet(): void
    {
        $this->calculator->expects(self::never())->method('calculatePrice');

        $this->client->request('GET', '/calculate-price');

        self::assertResponseStatusCodeSame(405);
    }

    /** @param array<string, mixed> $payload */
    private function postJson(array $payload): void
    {
        $this->client->request(
            'POST',
            '/calculate-price',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }
}
