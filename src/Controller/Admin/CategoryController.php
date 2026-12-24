<?php

namespace App\Controller\Admin;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/administration/categories', name: 'admin_category_')]
#[IsGranted('ROLE_ADMIN')]
class CategoryController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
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
    public function create(Request $request): JsonResponse
    {
        $data = $request->toArray();

        $category = new Category();
        $category->setName($data['name'] ?? '');
        $category->setDescription($data['description'] ?? null);

        if ($errors = $this->getErrors($category)) {
            return $this->json(['errors' => $errors], 422);
        }

        $this->em->persist($category);
        $this->em->flush();

        return $this->categoryJson($category, 201);
    }

    #[Route('/{id}', name: 'update', methods: ['PATCH'], requirements: ['id' => '\d+'])]
    public function update(Category $category, Request $request): JsonResponse
    {
        $data = $request->toArray();

        if (array_key_exists('name', $data)) {
            $category->setName($data['name'] ?? '');
        }
        if (array_key_exists('description', $data)) {
            $category->setDescription($data['description']);
        }

        if ($errors = $this->getErrors($category)) {
            return $this->json(['errors' => $errors], 422);
        }

        $this->em->flush();

        return $this->categoryJson($category);
    }

    #[Route('/{id}', name: 'delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(Category $category): Response
    {
        $count = count($category->getProducts());

        if ($count > 0) {
            return $this->json([
                'error' => "Cannot delete this category: it still has $count product(s).",
            ], 409);
        }

        $this->em->remove($category);
        $this->em->flush();

        return new Response(status: 204);
    }

    private function categoryJson(Category|array $data, int $status = 200): JsonResponse
    {
        return $this->json($data, $status, [], ['groups' => 'category:read']);
    }

    private function getErrors(Category $category): array
    {
        $errors = [];
        foreach ($this->validator->validate($category) as $violation) {
            $errors[$violation->getPropertyPath()][] = $violation->getMessage();
        }

        return $errors;
    }
}
