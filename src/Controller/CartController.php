<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ProductRepository;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Dto\AddCartItemInput;
use App\Dto\UpdateCartItemInput;
use App\Service\CartSummary;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
#[Route('/api/cart', name: 'cart_')]
#[IsGranted('ROLE_USER')]
class CartController extends AbstractController
{
    public function __construct(private CartService $cart, private CartSummary $cartSummary) {}

    #[Route('', name: 'show', methods: ['GET'])]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        return $this->cartJson($user);
    }

    #[Route('/items', name: 'add', methods: ['POST'])]
    public function add(
        #[CurrentUser] User $user,
        #[MapRequestPayload(acceptFormat: 'json')] AddCartItemInput $input,
        ProductRepository $products,
    ): JsonResponse {
        $product = $products->find($input->productId);
        if (!$product) {
            return $this->json(['error' => 'Product not found.'], 404);
        }

        try {
            $this->cart->add($user, $product, $input->quantity);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->cartJson($user, 201);
    }

    #[Route('/items/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(
        int $id,
        #[CurrentUser] User $user,
        #[MapRequestPayload(acceptFormat: 'json')] UpdateCartItemInput $input,
    ): JsonResponse {
        $item = $this->cart->findItem($user, $id);
        if (!$item) {
            return $this->json(['error' => 'Cart item not found.'], 404);
        }

        try {
            $this->cart->update($item, $input->quantity);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->cartJson($user);
    }

    #[Route('/items/{id}', name: 'remove', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function remove(int $id, #[CurrentUser] User $user): JsonResponse
    {
        $item = $this->cart->findItem($user, $id);
        if (!$item) {
            return $this->json(['error' => 'Cart item not found.'], 404);
        }

        $this->cart->remove($user, $item);

        return $this->cartJson($user);
    }

    private function cartJson(User $user, int $status = 200): JsonResponse
    {
        return $this->json($this->cartSummary->summarize($this->cart->getCart($user)), $status);
    }
}
