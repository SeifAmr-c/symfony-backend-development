<?php

namespace App\Controller\Admin;

use App\Entity\Order;
use App\Repository\OrderRepository;
use App\Service\OrderService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/administration/orders', name: 'admin_order_')]
#[IsGranted('ROLE_ADMIN')]
class OrderController extends AbstractController
{
    private const PER_PAGE = 10;

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request, OrderRepository $repo): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $status = $request->query->getString('status');

        if ($status !== '' && !in_array($status, Order::STATUSES, true)) {
            return $this->invalidStatus();
        }

        $filter = $status === '' ? [] : ['status' => $status];
        $total = $repo->count($filter);

        return $this->json([
            'items' => $repo->findBy($filter, ['id' => 'DESC'], self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
            'total' => $total,
        ], 200, [], ['groups' => ['order:list', 'order:admin']]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Order $order): JsonResponse
    {
        return $this->orderJson($order);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Order $order, Request $request, OrderService $orders): JsonResponse
    {
        $status = $request->toArray()['status'] ?? null;

        if (!in_array($status, Order::STATUSES, true)) {
            return $this->invalidStatus();
        }

        try {
            $orders->changeStatus($order, $status);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return $this->orderJson($order);
    }

    private function orderJson(Order $order): JsonResponse
    {
        return $this->json($order, 200, [], ['groups' => ['order:read', 'order:admin']]);
    }

    private function invalidStatus(): JsonResponse
    {
        return $this->json(['errors' => ['status' => ['Use one of: ' . implode(', ', Order::STATUSES)]]], 422);
    }
}
