<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\CalculatePriceRequest;
use App\Service\ProductPriceCalculator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PurchaseController
{
    public function __construct(
        private ProductPriceCalculator $priceCalculator,
    ) {
    }

    #[Route('/calculate-price', name: 'purchase.calculate-price', methods: ['POST'])]
    public function calculateTotalPrice(#[MapRequestPayload] CalculatePriceRequest $requestDto): JsonResponse
    {
        $price = $this->priceCalculator->calculatePrice(
            $requestDto->product,
            $requestDto->couponCode,
            $requestDto->taxNumber,
        );

        return new JsonResponse(['price' => $price]);
    }
}
