<?php

namespace App\Controller\Admin;

use App\Entity\Product;
use App\Repository\ProductRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\StockManagementService;
use App\Dto\CreateProductInput;
use App\Dto\ProductInput;
use App\Dto\StockChangeInput;
use App\Service\ProductService;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Doctrine\ORM\EntityManagerInterface;

#[Route('/administration/products', name: 'admin_product_')]
#[IsGranted('ROLE_ADMIN')]
class ProductController extends AbstractController
{
    private const PER_PAGE = 10;

    public function __construct(
        private ProductService $productService,
        private ProductRepository $products,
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
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload(acceptFormat: 'json')] CreateProductInput $input): JsonResponse
    {
        return $this->productJson($this->productService->create($input), 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Product $product, #[MapRequestPayload(acceptFormat: 'json')] ProductInput $input): JsonResponse
    {
        $this->productService->update($product, $input);

        return $this->productJson($product);
    }

    #[Route('/{id}/stock', name: 'stock', methods: ['PATCH'], requirements: ['id' => '\d+'])]
public function stock(
    Product $product,
    #[MapRequestPayload(acceptFormat: 'json')] StockChangeInput $input,
    StockManagementService $stock,
    EntityManagerInterface $em,
): JsonResponse {
    try {
        $stock->adjust($product, $input->change);
    } catch (\DomainException $e) {
        return $this->json(['error' => $e->getMessage()], 409);
    }

    $em->flush();

    return $this->productJson($product);
}

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Product $product): Response
    {
        if ($this->productService->deleteOrDeactivate($product)) {
            return new Response(status: 204);
        }

        return $this->json(['message' => 'Product has order history, so it was deactivated instead.']);
    }


    private function productJson(Product|array $data, int $status = 200): JsonResponse
    {
        return $this->json($data, $status, [], ['groups' => 'product:read']);
    }

}
