<?php

namespace App\Controller;

use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api', name: 'store_')]
class StoreController extends AbstractController
{
    private const PER_PAGE = 10;

    #[Route('/products', name: 'products', methods: ['GET'])]
    public function products(Request $request, ProductRepository $repo): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));

        $result = $repo->findForStore(
            $request->query->getInt('category') ?: null,
            trim($request->query->getString('search')),
            $page,
            self::PER_PAGE,
        );
        $total = $result->getTotalCount();   

        return $this->json([
            'items' => iterator_to_array($result),
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
            'total' => $total,
        ], 200, [], ['groups' => 'product:read']);
    }

    #[Route('/products/{id}', name: 'product', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function product(Product $product): JsonResponse
    {
        if (!$product->isActive()) {
            throw $this->createNotFoundException('Product not found.');
        }

        return $this->json($product, 200, [], ['groups' => 'product:read']);
    }

    #[Route('/categories', name: 'categories', methods: ['GET'])]
    public function categories(CategoryRepository $repo): JsonResponse
    {
        return $this->json($repo->findBy([], ['name' => 'ASC']), 200, [], ['groups' => 'category:read']);
    }
}
