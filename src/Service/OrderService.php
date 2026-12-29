<?php

namespace App\Service;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class OrderService
{
    public function __construct(
        private EntityManagerInterface $em,
        private StockManagementService $stock,
    ) {}

    public function checkout(User $user): Order
    {
        return $this->em->wrapInTransaction(function () use ($user): Order {
            $cart = $user->getCart();
            if (!$cart) {
                throw new \DomainException('Your cart is empty.');
            }

            // Lock the cart, so a double click can't create two orders
            $this->em->refresh($cart, LockMode::PESSIMISTIC_WRITE);

            $cartItems = $cart->getCartItems()->toArray();
            if (!$cartItems) {
                throw new \DomainException('Your cart is empty.');
            }

            // Always lock products in the same order, to avoid deadlocks
            usort($cartItems, fn ($a, $b) => $a->getProduct()->getId() <=> $b->getProduct()->getId());

            $order = new Order();
            $order->setUser($user);
            $order->setStatus('pending');
            $total = '0.00';

            foreach ($cartItems as $cartItem) {
                $product = $cartItem->getProduct();
                $quantity = $cartItem->getQuantity();

                // Lock the row and re-read its current price and stock
                $this->em->refresh($product, LockMode::PESSIMISTIC_WRITE);

                if (!$product->isActive()) {
                    throw new \DomainException("\"{$product->getName()}\" is no longer available.");
                }

                $this->stock->adjust($product, -$quantity);

                $subtotal = bcmul($product->getPrice(), (string) $quantity, 2);
                $total = bcadd($total, $subtotal, 2);

                $item = new OrderItem();
                $item->setProduct($product);
                $item->setProductName($product->getName());
                $item->setUnitPrice($product->getPrice());
                $item->setQuantity($quantity);
                $item->setSubtotal($subtotal);

                $order->addOrderItem($item);
                $this->em->persist($item);

                $cart->removeCartItem($cartItem);
            }

            $order->setTotalAmount($total);
            $this->em->persist($order);

            return $order;
        });
    }
}
