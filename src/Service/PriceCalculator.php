<?php
namespace App\Service;

class PriceCalculator
{

public function withTax(float $price):float
{
    return $price * 1.14;
}

public function withDiscount(float $price, int $percentage)
{
    return $price - ($price * $percentage / 100);
}

}
