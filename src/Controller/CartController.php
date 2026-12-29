<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ProductRepository;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/cart', name: 'cart_')]
#[IsGranted('ROLE_USER')]
class CartController extends AbstractController
{
    public function __construct(private CartService $cart) {}

    #[Route('', name: 'show', methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json($this->cart->summary($user));
    }

    #[Route('/items', name: 'add', methods: ['POST'])]
    public function add(#[CurrentUser] User $user, Request $request, ProductRepository $products): JsonResponse
    {
        $data = $request->toArray();
        $quantity = $data['quantity'] ?? 1;

        if (!is_int($quantity) || $quantity < 1) {
            return $this->invalidQuantity();
        }

        $product = $products->find((int) ($data['productId'] ?? 0));
        if (!$product) {
            return $this->json(['error' => 'Product not found.'], 404);
        }

        try {
            $this->cart->add($user, $product, $quantity);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->json($this->cart->summary($user), 201);
    }

    #[Route('/items/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, #[CurrentUser] User $user, Request $request): JsonResponse
    {
        $quantity = $request->toArray()['quantity'] ?? null;

        if (!is_int($quantity) || $quantity < 1) {
            return $this->invalidQuantity();
        }

        $item = $this->cart->findItem($user, $id);
        if (!$item) {
            return $this->json(['error' => 'Cart item not found.'], 404);
        }

        try {
            $this->cart->update($item, $quantity);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->json($this->cart->summary($user));
    }

    #[Route('/items/{id}', name: 'remove', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function remove(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $item = $this->cart->findItem($user, $id);
        if (!$item) {
            return $this->json(['error' => 'Cart item not found.'], 404);
        }

        $this->cart->remove($user, $item);

        return $this->json($this->cart->summary($user));
    }

    private function invalidQuantity(): JsonResponse
    {
        return $this->json(['errors' => ['quantity' => ['Quantity must be a whole number, 1 or more.']]], 422);
    }
}
