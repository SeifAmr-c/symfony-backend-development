<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Dto\CategoryInput;
use App\Service\CategoryService;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;

#[Route('/administration/categories', name: 'admin_category_')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractController
{
    public function __construct(
        private CategoryService $categoryService
    ) {}

    #[Route('', name: 'index', methods: ['GET'])]
    public function index(CategoryRepository $repo): JsonResponse
    {
        return $this->categoryJson($repo->findBy([], ['name' => 'ASC']));
    }

    #[Route('/{id}', name: 'show', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function show(Category $category): JsonResponse
    {
        return $this->categoryJson($category);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[Route('', name: 'create', methods: ['POST'])]
    public function create(#[MapRequestPayload(acceptFormat: 'json')] CategoryInput $input): JsonResponse
    {
        return $this->categoryJson($this->categoryService->create($input), 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Category $category, #[MapRequestPayload(acceptFormat: 'json')] CategoryInput $input): JsonResponse
    {
        $this->categoryService->update($category, $input);

        return $this->categoryJson($category);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Category $category): Response
    {
        try {
            $this->categoryService->delete($category);
        } catch (\DomainException $e) {
            return $this->json(['error' => $e->getMessage()], 409);
        }

        return new Response(status: 204);
    }

    private function categoryJson(Category|array $data, int $status = 200): JsonResponse
    {
        return $this->json($data, $status, [], ['groups' => 'category:read']);
    }

}
