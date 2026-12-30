<?php

namespace App\Service;

use App\Dto\CreateProductInput;
use App\Dto\ProductInput;
use App\Entity\Product;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Doctrine\DBAL\LockMode;
class ProductService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
        private CategoryRepository $categories,
        private StockManagementService $stock,
    ) {}

    public function changeStock(Product $product, int $change): void
    {
        $this->em->wrapInTransaction(function () use ($product, $change): void {
            $this->em->refresh($product, LockMode::PESSIMISTIC_WRITE);

            $this->stock->adjust($product, $change);
        });
    }

    public function create(CreateProductInput $input): Product
    {
        $product = new Product();
        $product->setIsActive(true);
        $product->setStockQuantity($input->stockQuantity);

        $this->apply($input, $product);
        $this->validate($product);

        $this->em->persist($product);
        $this->em->flush();

        return $product;
    }

    public function update(Product $product, ProductInput $input): void
    {
        $this->apply($input, $product);
        $this->validate($product);

        $this->em->flush();
    }

    /** Returns true if deleted, false if only deactivated */
    public function deleteOrDeactivate(Product $product): bool
    {
        $canDelete = $product->getOrderItems()->isEmpty();

        if ($canDelete) {
            $this->em->remove($product);
        } else {
            $product->setIsActive(false);
        }

        $this->em->flush();

        return $canDelete;
    }

    /** Copies only the fields that were sent */
    private function apply(ProductInput $input, Product $product): void
    {
        if ($input->wasSent('name')) {
            $product->setName($input->name ?? '');
        }
        if ($input->wasSent('description')) {
            $product->setDescription($input->description);
        }
        if ($input->wasSent('price')) {
            $product->setPrice((string) $input->price);
        }
        if ($input->wasSent('isActive')) {
            $product->setIsActive($input->isActive);
        }
        if ($input->wasSent('categoryId')) {
            $category = $input->categoryId === null ? null : $this->categories->find($input->categoryId);
            $product->setCategory($category);
        }
    }

    private function validate(Product $product): void
    {
        $violations = $this->validator->validate($product);

        if (count($violations) > 0) {
            throw new ValidationFailedException($product, $violations);
        }
    }
}
