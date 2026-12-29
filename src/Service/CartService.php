<?php

namespace App\Service;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Product;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CartService
{
    public function __construct(private EntityManagerInterface $em) {}

    public function getCart(User $user): Cart
    {
        $cart = $user->getCart();

        if (!$cart) {
            $cart = new Cart();
            $user->setCart($cart);
            $this->em->persist($cart);
        }

        return $cart;
    }

    public function add(User $user, Product $product, int $quantity): void
    {
        $cart = $this->getCart($user);
        $item = null;

        foreach ($cart->getCartItems() as $existing) {
            if ($existing->getProduct() === $product) {
                $item = $existing;
            }
        }

        $newQuantity = ($item?->getQuantity() ?? 0) + $quantity;
        $this->checkAvailable($product, $newQuantity);

        if (!$item) {
            $item = new CartItem();
            $item->setProduct($product);
            $cart->addCartItem($item);
            $this->em->persist($item);
        }

        $item->setQuantity($newQuantity);
        $cart->touch();
        $this->em->flush();
    }

    public function update(CartItem $item, int $quantity): void
    {
        $this->checkAvailable($item->getProduct(), $quantity);

        $item->setQuantity($quantity);
        $item->getCart()->touch();
        $this->em->flush();
    }

    public function remove(User $user, CartItem $item): void
    {
        $this->getCart($user)->removeCartItem($item);
        $this->em->flush();
    }

    /** Searches only inside this user's own cart */
    public function findItem(User $user, int $itemId): ?CartItem
    {
        foreach ($this->getCart($user)->getCartItems() as $item) {
            if ($item->getId() === $itemId) {
                return $item;
            }
        }

        return null;
    }

    public function summary(User $user): array
    {
        $items = [];
        $total = '0.00';

        foreach ($this->getCart($user)->getCartItems() as $item) {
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

    private function checkAvailable(Product $product, int $quantity): void
    {
        if (!$product->isActive()) {
            throw new \DomainException('This product is not available.');
        }

        if ($quantity > $product->getStockQuantity()) {
            throw new \DomainException("Only {$product->getStockQuantity()} in stock.");
        }
    }
}
