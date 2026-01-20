<?php

namespace App\Repository;

use App\Entity\Key;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class KeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Key::class);
    }

    public function findAllWithCurrentLoan(): array
    {
        return $this->createQueryBuilder('k')
            ->leftJoin('k.currentLoan', 'cl')
            ->addSelect('cl')
            ->orderBy('k.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllWithActiveLoan(): array
    {
        // Charger toutes les clés avec tous leurs prêts
        // L'entité Key::getActiveLoan() filtre le prêt actif
        return $this->createQueryBuilder('k')
            ->leftJoin('k.loans', 'l')
            ->addSelect('l')
            ->orderBy('k.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count keys currently borrowed (with active loans)
     */
    public function countCurrentlyBorrowed(): int
    {
        return (int) $this->createQueryBuilder('k')
            ->select('COUNT(k.id)')
            ->innerJoin('k.loans', 'l')
            ->where('l.returnedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find keys with pagination and filters
     * @return array{items: Key[], total: int, page: int, pages: int, limit: int}
     */
    public function findPaginated(int $page = 1, int $limit = 20, ?bool $onlyBorrowed = null): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('k')
            ->leftJoin('k.currentLoan', 'cl')->addSelect('cl');

        if ($onlyBorrowed === true) {
            $qb->andWhere('cl.returnedAt IS NULL')
                ->andWhere('cl.id IS NOT NULL');
        } elseif ($onlyBorrowed === false) {
            $qb->andWhere('cl.id IS NULL OR cl.returnedAt IS NOT NULL');
        }

        $qb->orderBy('k.number', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }
}
