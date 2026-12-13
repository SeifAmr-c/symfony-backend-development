<?php

namespace App\Controller;
use App\Service\PriceCalculator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
class PriceController extends AbstractController
{
    public function __construct(private pricecalculator $priceCalculator)
    {
    }
    #[Route('/price/{amount}',methods:['GET'])]
    public function show(float $amount):JsonResponse
    {
        return $this->json([
            'price'=>$amount,
            'withTax'=>$this->priceCalculator->withTax($amount),
            'withDiscount'=>$this->priceCalculator->withDiscount($amount,10)
        ]);
    }

}
