<?php

namespace App\Service;

use App\Dto\CategoryInput;
use App\Entity\Category;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CategoryService
{
    public function __construct(
        private EntityManagerInterface $em,
        private ValidatorInterface $validator,
    ) {}

    public function create(CategoryInput $input): Category
    {
        $category = new Category();

        $this->apply($input, $category);
        $this->validate($category);

        $this->em->persist($category);
        $this->em->flush();

        return $category;
    }

    public function update(Category $category, CategoryInput $input): void
    {
        $this->apply($input, $category);
        $this->validate($category);

        $this->em->flush();
    }

    /** A category that still has products can't be deleted */
    public function delete(Category $category): void
    {
        $count = count($category->getProducts());

        if ($count > 0) {
            throw new \DomainException("Cannot delete this category: it still has $count product(s).");
        }

        $this->em->remove($category);
        $this->em->flush();
    }

    private function apply(CategoryInput $input, Category $category): void
    {
        if ($input->wasSent('name')) {
            $category->setName($input->name ?? '');
        }
        if ($input->wasSent('description')) {
            $category->setDescription($input->description);
        }
    }

    private function validate(Category $category): void
    {
        $violations = $this->validator->validate($category);

        if (count($violations) > 0) {
            throw new ValidationFailedException($category, $violations);
        }
    }
}
