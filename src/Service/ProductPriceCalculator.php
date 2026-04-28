<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\PriceQuote;
use App\Entity\Coupon;
use App\Enum\Country;
use App\Enum\Entity\CouponType;
use App\Repository\CouponRepository;
use App\Repository\ProductRepository;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class ProductPriceCalculator
{
    private const RESULT_SCALE = 2;
    private const INTERNAL_SCALE = 6;

    public function __construct(
        private readonly ProductRepository $productRepository,
        private readonly CouponRepository $couponRepository,
    ) {
    }

    /** @return numeric-string */
    public function calculatePrice(int $productId, ?string $couponCode, string $taxNumber): string
    {
        return $this->quote($productId, $couponCode, $taxNumber)->totalPrice;
    }

    public function quote(int $productId, ?string $couponCode, string $taxNumber): PriceQuote
    {
        $product = $this->productRepository->find($productId)
            ?? throw new UnprocessableEntityHttpException(\sprintf('Product with id %d not found.', $productId));

        $coupon = null;
        if (null !== $couponCode) {
            $coupon = $this->couponRepository->findOneBy(['code' => $couponCode])
                ?? throw new UnprocessableEntityHttpException(\sprintf('Coupon "%s" not found.', $couponCode));
        }

        $countryCode = substr($taxNumber, 0, 2);
        $country = Country::tryFrom($countryCode)
            ?? throw new UnprocessableEntityHttpException(\sprintf('Unknown country code "%s" in tax number.', $countryCode));

        $afterDiscount = $this->applyCoupon($product->getPrice(), $coupon);
        $afterTax = $this->applyVat($afterDiscount, $country);

        // bcadd at RESULT_SCALE truncates extra digits — chosen over rounding so
        // displayed totals never exceed what bcmath actually computed.
        $totalPrice = bcadd($afterTax, '0', self::RESULT_SCALE);

        return new PriceQuote($product, $coupon, $totalPrice);
    }

    /**
     * @param numeric-string $price
     *
     * @return numeric-string
     */
    private function applyCoupon(string $price, ?Coupon $coupon): string
    {
        if (null === $coupon) {
            return $price;
        }

        $discount = match ($coupon->getType()) {
            CouponType::FIXED => $coupon->getValue(),
            CouponType::PERCENT => bcdiv(
                bcmul($price, $coupon->getValue(), self::INTERNAL_SCALE),
                '100',
                self::INTERNAL_SCALE,
            ),
        };

        $discounted = bcsub($price, $discount, self::INTERNAL_SCALE);

        return bccomp($discounted, '0', self::INTERNAL_SCALE) > 0 ? $discounted : '0';
    }

    /**
     * @param numeric-string $netPrice
     *
     * @return numeric-string
     */
    private function applyVat(string $netPrice, Country $country): string
    {
        $vat = bcmul($netPrice, $country->vatRate(), self::INTERNAL_SCALE);

        return bcadd($netPrice, $vat, self::INTERNAL_SCALE);
    }
}
