<?php
namespace App\Service;
use Psr\Log\LoggerInterface;

class PriceCalculator
{

public function __construct(private LoggerInterface $logger) {}

public function withTax(float $price):float
{
    $result =$price * 1.14;
    $this->logger->info('Tax Calculated',[
        'price'=>$price,
        'result'=>$result
    ]);
    return $result;
}

public function withDiscount(float $price, int $percentage)
{
    if ($percentage > 50)
        {
            $this->logger->warning('Large discount applied', ['percent' => $percentage]);
        }
    return $price - ($price * $percentage / 100);
}

}
