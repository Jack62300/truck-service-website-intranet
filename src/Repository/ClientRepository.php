<?php

namespace App\Repository;

use App\Entity\Client;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Client>
 */
class ClientRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    /**
     * Recherche paginée avec filtres
     *
     * @return array{items: Client[], total: int, page: int, pages: int, limit: int}
     */
    public function searchPaginated(
        ?string $query = null,
        ?string $type = null,
        ?bool $active = null,
        int $page = 1,
        int $limit = 20
    ): array {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('c')
            ->orderBy('c.name', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        // Recherche texte
        if ($query !== null && trim($query) !== '') {
            $needle = '%' . mb_strtolower(trim($query)) . '%';
            $qb->andWhere('LOWER(c.name) LIKE :q OR LOWER(c.contactName) LIKE :q OR LOWER(c.contactEmail) LIKE :q')
               ->setParameter('q', $needle);
        }

        // Filtre par type
        if ($type !== null && $type !== '') {
            $qb->andWhere('c.type = :type')
               ->setParameter('type', $type);
        }

        // Filtre actif/inactif
        if ($active !== null) {
            $qb->andWhere('c.isActive = :active')
               ->setParameter('active', $active);
        }

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = (int) max(1, ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }

    /**
     * Recherche pour autocomplete
     *
     * @return Client[]
     */
    public function findForAutocomplete(string $query, int $limit = 10): array
    {
        $needle = '%' . mb_strtolower(trim($query)) . '%';

        return $this->createQueryBuilder('c')
            ->where('LOWER(c.name) LIKE :q')
            ->andWhere('c.isActive = :active')
            ->setParameter('q', $needle)
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve tous les clients actifs par type
     *
     * @return Client[]
     */
    public function findActiveByType(?string $type = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC');

        if ($type !== null) {
            $qb->andWhere('c.type = :type')
               ->setParameter('type', $type);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte les clients par type
     *
     * @return array<string, int>
     */
    public function countByType(): array
    {
        $result = $this->createQueryBuilder('c')
            ->select('c.type, COUNT(c.id) as count')
            ->groupBy('c.type')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($result as $row) {
            $counts[$row['type']] = (int) $row['count'];
        }

        return $counts;
    }
}
