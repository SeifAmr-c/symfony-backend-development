<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Repository\CategoryRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use App\Service\StockManagementService;

#[Route('/administration/products', name: 'admin_product_')]
#[IsGranted('ROLE_ADMIN')]
class ProductController extends AbstractController
{
    private const PER_PAGE = 10;

    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
        private ProductRepository $products,
        private CategoryRepository $categories,
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(Request $request): JsonResponse
    {
        $page = max(1, $request->query->getInt('page', 1));
        $total = $this->products->count([]);

        return $this->productJson([
            'items' => $this->products->findBy([], ['id' => 'DESC'], self::PER_PAGE, ($page - 1) * self::PER_PAGE),
            'page' => $page,
            'pages' => (int) ceil($total / self::PER_PAGE),
            'total' => $total,
        ]);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Product $product): JsonResponse
    {
        return $this->productJson($product);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();
        $stock = $data['stockQuantity'] ?? 0;

        if (!is_int($stock)) {
            return $this->json(['errors' => ['stockQuantity' => ['Stock must be a whole number.']]], 422);
        }

        $product = new Product();
        $product->setIsActive(true);
        $product->setStockQuantity($stock);
        $this->fill($product, $data);

        if ($errors = $this->getErrors($product)) {
            return $this->json(['errors' => $errors], 422);
        }

        $this->em->persist($product);
        $this->em->flush();

        return $this->productJson($product, 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Product $product, Request $request): JsonResponse
    {
        $this->fill($product, $request->toArray());

        if ($errors = $this->getErrors($product)) {
            return $this->json(['errors' => $errors], 422);
        }

        $this->em->flush();

        return $this->productJson($product);
    }
    
    #[Route('/{id}/stock', name: 'stock', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function stock(Product $product, Request $request, StockManagementService $stock): JsonResponse
    {
        $change = $request->toArray()['change'] ?? null;

        if (!is_int($change) || $change === 0) {
            return $this->json(['errors' => ['change' => ['Send a whole number like 5 or -3.']]], 422);
        }

        try {
            $stock->adjust($product, $change);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        $this->em->flush();

        return $this->productJson($product);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Product $product): Response
    {
        if (!$product->getOrderItems()->isEmpty()) {
            $product->setIsActive(false);
            $this->em->flush();

            return $this->json(['message' => 'Product has order history, so it was deactivated instead.']);
        }

        $this->em->remove($product);
        $this->em->flush();

        return new Response(status: 204);
    }

    /** Copies only the fields that were sent */
    private function fill(Product $product, array $data): void
    {
        if (array_key_exists('name', $data)) {
            $product->setName($data['name'] ?? '');
        }
        if (array_key_exists('description', $data)) {
            $product->setDescription($data['description']);
        }
        if (array_key_exists('price', $data)) {
            $product->setPrice((string) $data['price']);
        }
        if (array_key_exists('isActive', $data)) {
            $product->setIsActive((bool) $data['isActive']);
        }
        if (array_key_exists('categoryId', $data)) {
            $product->setCategory($this->categories->find((int) $data['categoryId']));
        }
    }

    private function productJson(Product|array $data, int $status = 200): JsonResponse
    {
        return $this->json($data, $status, [], ['groups' => 'product:read']);
    }

    private function getErrors(Product $product): array
    {
        $errors = [];
        foreach ($this->validator->validate($product) as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return $errors;
    }
}
