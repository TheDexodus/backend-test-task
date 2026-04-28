<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\CalculatePriceRequest;
use App\Dto\Request\PurchaseRequest;
use App\Exception\PaymentFailedException;
use App\Service\ProductPriceCalculator;
use App\Service\PurchaseService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PurchaseController
{
    public function __construct(
        private ProductPriceCalculator $priceCalculator,
        private PurchaseService $purchaseService,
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

    #[Route('/purchase', name: 'purchase.purchase', methods: ['POST'])]
    public function purchase(#[MapRequestPayload] PurchaseRequest $requestDto): JsonResponse
    {
        try {
            $purchase = $this->purchaseService->purchase(
                $requestDto->product,
                $requestDto->couponCode,
                $requestDto->taxNumber,
                $requestDto->paymentProcessor,
            );
        } catch (PaymentFailedException $e) {
            throw new UnprocessableEntityHttpException($e->getMessage(), $e);
        }

        return new JsonResponse([
            'id' => $purchase->getId(),
            'price' => $purchase->getTotalPrice(),
        ]);
    }
}
