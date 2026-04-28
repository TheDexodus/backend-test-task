<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Coupon;
use App\Entity\Product;
use App\Enum\Entity\CouponType;
use App\Repository\CouponRepository;
use App\Repository\ProductRepository;
use App\Service\ProductPriceCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

final class ProductPriceCalculatorTest extends TestCase
{
    private ProductRepository&MockObject $products;
    private CouponRepository&MockObject $coupons;
    private ProductPriceCalculator $calculator;

    protected function setUp(): void
    {
        $this->products = $this->createMock(ProductRepository::class);
        $this->coupons = $this->createMock(CouponRepository::class);
        $this->calculator = new ProductPriceCalculator($this->products, $this->coupons);
    }

    /**
     * @return iterable<string, array{numeric-string, ?CouponType, ?numeric-string, string, numeric-string}>
     *                                                                                                       [productPrice, couponType (null = no coupon), couponValue, taxNumber, expected]
     */
    public static function priceCases(): iterable
    {
        yield 'README example: 100 + 6% coupon + GR 24% = 116.56' => ['100.00', CouponType::PERCENT, '6', 'GR123456789', '116.56'];

        yield 'No coupon, GR 24%: 100 -> 124.00' => ['100.00', null, null, 'GR123456789', '124.00'];

        yield 'No coupon, DE 19%: 100 -> 119.00' => ['100.00', null, null, 'DE123456789', '119.00'];

        yield 'No coupon, IT 22%: 100 -> 122.00' => ['100.00', null, null, 'IT12345678901', '122.00'];

        yield 'No coupon, FR 20%: 100 -> 120.00' => ['100.00', null, null, 'FRAB123456789', '120.00'];

        yield 'Fixed 15 EUR coupon, FR 20%: (100 - 15) * 1.20 = 102.00' => ['100.00', CouponType::FIXED, '15.00', 'FRAB123456789', '102.00'];

        yield 'Percent 100% coupon zeroes the base, IT 22%: 0.00' => ['100.00', CouponType::PERCENT, '100', 'IT12345678901', '0.00'];

        yield 'Fixed coupon larger than price clamps to 0, DE 19%' => ['10.00', CouponType::FIXED, '50.00', 'DE123456789', '0.00'];

        yield 'Fractional intermediate result truncates to 2 decimals' => ['33.33', null, null, 'IT12345678901', '40.66'];
    }

    /**
     * @param numeric-string  $productPrice
     * @param ?numeric-string $couponValue
     * @param numeric-string  $expected
     */
    #[DataProvider('priceCases')]
    public function testCalculatePrice(
        string $productPrice,
        ?CouponType $couponType,
        ?string $couponValue,
        string $taxNumber,
        string $expected,
    ): void {
        $this->products
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($this->makeProduct($productPrice));

        $couponCode = null;
        if (null !== $couponType) {
            self::assertNotNull($couponValue);
            $couponCode = 'TESTCODE';
            $this->coupons
                ->expects(self::once())
                ->method('findOneBy')
                ->with(['code' => $couponCode])
                ->willReturn($this->makeCoupon($couponCode, $couponType, $couponValue));
        } else {
            $this->coupons
                ->expects(self::never())
                ->method('findOneBy');
        }

        self::assertSame(
            $expected,
            $this->calculator->calculatePrice(1, $couponCode, $taxNumber),
        );
    }

    public function testThrowsUnprocessableEntityWhenProductMissing(): void
    {
        $this->products
            ->expects(self::once())
            ->method('find')
            ->with(404)
            ->willReturn(null);

        $this->coupons
            ->expects(self::never())
            ->method('findOneBy');

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Product with id 404 not found.');

        $this->calculator->calculatePrice(404, null, 'DE123456789');
    }

    public function testThrowsUnprocessableEntityWhenCouponMissing(): void
    {
        $this->products
            ->method('find')
            ->with(1)
            ->willReturn($this->makeProduct('100.00'));

        $this->coupons
            ->expects(self::once())
            ->method('findOneBy')
            ->with(['code' => 'NOPE'])
            ->willReturn(null);

        $this->expectException(UnprocessableEntityHttpException::class);
        $this->expectExceptionMessage('Coupon "NOPE" not found.');

        $this->calculator->calculatePrice(1, 'NOPE', 'DE123456789');
    }

    public function testProductLookupSkipsCouponLookupWhenNoCode(): void
    {
        $this->products
            ->expects(self::once())
            ->method('find')
            ->with(1)
            ->willReturn($this->makeProduct('20.00'));

        $this->coupons
            ->expects(self::never())
            ->method('findOneBy');

        self::assertSame('23.80', $this->calculator->calculatePrice(1, null, 'DE123456789'));
    }

    /** @param numeric-string $price */
    private function makeProduct(string $price): Product
    {
        return (new Product())
            ->setName('Test product')
            ->setPrice($price);
    }

    /** @param numeric-string $value */
    private function makeCoupon(string $code, CouponType $type, string $value): Coupon
    {
        return (new Coupon())
            ->setCode($code)
            ->setType($type)
            ->setValue($value);
    }
}
