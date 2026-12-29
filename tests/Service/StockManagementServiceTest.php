<?php

namespace App\Tests\Service;

use App\Entity\Product;
use App\Service\StockManagementService;
use PHPUnit\Framework\TestCase;

class StockManagementServiceTest extends TestCase
{
    public function testStockIsChanged(): void
    {
        $product = (new Product())->setName('Mouse')->setStockQuantity(10);

        (new StockManagementService())->adjust($product, -3);

        self::assertSame(7, $product->getStockQuantity());
    }

    public function testStockCannotGoBelowZero(): void
    {
        $product = (new Product())->setName('Mouse')->setStockQuantity(2);

        $this->expectException(\DomainException::class);

        (new StockManagementService())->adjust($product, -3);
    }
}
