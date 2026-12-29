<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Order;
use App\Repository\OrderRepository;
#[Route('/api/orders', name: 'order_')]
#[IsGranted('ROLE_USER')]
class OrderController extends AbstractController
{
    #[Route('', name: 'checkout', methods: ['POST'])]
    public function checkout(#[CurrentUser] User $user, OrderService $orders): JsonResponse
    {
        try {
            $order = $orders->checkout($user);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->json($order, 201, [], ['groups' => 'order:read']);
    }
    
    #[Route('', name: 'index', methods: ['GET'])]
    public function index(#[CurrentUser] User $user, OrderRepository $repo): JsonResponse
    {
        $orders = $repo->findBy(['user' => $user], ['id' => 'DESC']);

        return $this->json($orders, 200, [], ['groups' => 'order:list']);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Order $order, #[CurrentUser] User $user): JsonResponse
    {
        if ($order->getUser() !== $user) {
            throw $this->createAccessDeniedException();
        }

        return $this->json($order, 200, [], ['groups' => 'order:read']);
    }
}
