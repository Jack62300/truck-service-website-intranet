<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;


final class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }
    /**
     * Pagination + recherche.
     * - $q : recherche sur email / nom / prenom / matricule
     * - $active : null = tous, true = actifs, false = inactifs
     */
    public function searchPaginated(?string $q, ?bool $active, int $page, int $limit): array
    {
        $page = max(1, $page);
        $limit = max(1, min(200, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('u')
            ->orderBy('u.nom', 'ASC')
            ->addOrderBy('u.prenom', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        if ($q !== null && trim($q) !== '') {
            $needle = '%' . mb_strtolower(trim($q)) . '%';
            $qb->andWhere('LOWER(u.email) LIKE :q OR LOWER(u.nom) LIKE :q OR LOWER(u.prenom) LIKE :q OR LOWER(u.matricule) LIKE :q')
               ->setParameter('q', $needle);
        }

        if ($active !== null) {
            $qb->andWhere('u.isActive = :active')
               ->setParameter('active', $active);
        }

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = (int) max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }
}
