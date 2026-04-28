<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ProductPurchase;
use App\Enum\PaymentProcessorName;
use App\PaymentProcessor\PaymentProcessorRegistry;
use Doctrine\ORM\EntityManagerInterface;

readonly class PurchaseService
{
    public function __construct(
        private ProductPriceCalculator $priceCalculator,
        private PaymentProcessorRegistry $processors,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function purchase(
        int $productId,
        ?string $couponCode,
        string $taxNumber,
        PaymentProcessorName $processorName,
    ): ProductPurchase {
        $quote = $this->priceCalculator->quote($productId, $couponCode, $taxNumber);

        $this->processors->get($processorName)->pay($quote->totalPrice);

        $purchase = (new ProductPurchase())
            ->setProduct($quote->product)
            ->setCoupon($quote->coupon)
            ->setTaxNumber($taxNumber)
            ->setPaymentProcessor($processorName->value)
            ->setTotalPrice($quote->totalPrice);

        $this->entityManager->persist($purchase);
        $this->entityManager->flush();

        return $purchase;
    }
}
