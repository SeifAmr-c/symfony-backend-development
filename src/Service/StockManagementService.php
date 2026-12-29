<?php

namespace App\Service;

use App\Entity\Product;

class StockManagementService
{
    public function adjust(Product $product, int $change): void
    {
        $newStock = $product->getStockQuantity() + $change;

        if ($newStock < 0) {
            throw new \DomainException(sprintf(
                'Not enough stock for "%s": only %d available.',
                $product->getName(),
                $product->getStockQuantity(),
            ));
        }

        $product->setStockQuantity($newStock);
    }
}
