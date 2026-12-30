<?php

namespace App\Service;

use App\Entity\Cart;

class CartSummary
{
    public function summarize(Cart $cart): array
    {
        $items = [];
        $total = '0.00';

        foreach ($cart->getCartItems() as $item) {
            $product = $item->getProduct();
            $subtotal = bcmul($product->getPrice(), (string) $item->getQuantity(), 2);
            $total = bcadd($total, $subtotal, 2);

            $items[] = [
                'id' => $item->getId(),
                'productId' => $product->getId(),
                'name' => $product->getName(),
                'unitPrice' => $product->getPrice(),
                'quantity' => $item->getQuantity(),
                'subtotal' => $subtotal,
            ];
        }

        return ['items' => $items, 'total' => $total];
    }
}
