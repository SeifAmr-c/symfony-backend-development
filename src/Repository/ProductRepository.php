<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\OffsetPaginator;
use Doctrine\ORM\Tools\Pagination\Window;
use Doctrine\ORM\Tools\Pagination\WindowPage;

class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    public function findForStore(?int $categoryId, string $search, int $page, int $perPage): WindowPage
    {
        $qb = $this->createQueryBuilder('p')
            ->join('p.category', 'c')
            ->addSelect('c')
            ->where('p.isActive = true')
            ->orderBy('p.name', 'ASC')
            ->addOrderBy('p.id', 'ASC');

        if ($categoryId) {
            $qb->andWhere('c.id = :category')->setParameter('category', $categoryId);
        }

        if ($search !== '') {
            $qb->andWhere('p.name LIKE :search')
            ->setParameter('search', '%' . addcslashes($search, '%_') . '%');
        }

        return (new OffsetPaginator(fetchJoinCollection: false))
            ->paginate($qb->getQuery(), Window::fromPageNumberAndSize($page, $perPage));
    }
}

