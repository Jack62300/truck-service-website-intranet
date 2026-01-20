<?php

namespace App\Repository;

use App\Entity\Client;
use App\Entity\Site;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Site>
 */
class SiteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Site::class);
    }

    /**
     * Search sites with pagination and filters
     *
     * @return array{items: Site[], page: int, pages: int, total: int}
     */
    public function searchPaginated(
        ?string $query = null,
        ?string $clientType = null,
        ?int $clientId = null,
        ?bool $active = null,
        int $page = 1,
        int $limit = 20
    ): array {
        $qb = $this->createQueryBuilder('s')
            ->leftJoin('s.client', 'c')
            ->addSelect('c')
            ->orderBy('s.name', 'ASC');

        if ($query !== null && $query !== '') {
            $qb->andWhere('s.name LIKE :query OR s.city LIKE :query OR s.address LIKE :query OR c.name LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($clientType !== null && $clientType !== '') {
            $qb->andWhere('c.type = :clientType')
               ->setParameter('clientType', $clientType);
        }

        if ($clientId !== null) {
            $qb->andWhere('c.id = :clientId')
               ->setParameter('clientId', $clientId);
        }

        if ($active !== null) {
            $qb->andWhere('s.isActive = :active')
               ->setParameter('active', $active);
        }

        // Count total
        $countQb = clone $qb;
        $countQb->select('COUNT(s.id)');
        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        // Paginate
        $pages = max(1, (int) ceil($total / $limit));
        $page = max(1, min($page, $pages));
        $offset = ($page - 1) * $limit;

        $items = $qb
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ];
    }

    /**
     * Find sites for autocomplete search
     *
     * @return Site[]
     */
    public function findForAutocomplete(string $query, int $limit = 10): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.client', 'c')
            ->addSelect('c')
            ->where('s.name LIKE :query OR s.city LIKE :query OR c.name LIKE :query')
            ->andWhere('s.isActive = true')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('s.name', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find active sites by client
     *
     * @return Site[]
     */
    public function findActiveByClient(Client $client): array
    {
        return $this->createQueryBuilder('s')
            ->where('s.client = :client')
            ->andWhere('s.isActive = true')
            ->setParameter('client', $client)
            ->orderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find all active sites
     *
     * @return Site[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('s')
            ->leftJoin('s.client', 'c')
            ->addSelect('c')
            ->where('s.isActive = true')
            ->andWhere('c.isActive = true')
            ->orderBy('c.name', 'ASC')
            ->addOrderBy('s.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count sites by client type
     *
     * @return array<string, int>
     */
    public function countByClientType(): array
    {
        $results = $this->createQueryBuilder('s')
            ->select('c.type, COUNT(s.id) as cnt')
            ->leftJoin('s.client', 'c')
            ->groupBy('c.type')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['type']] = (int) $row['cnt'];
        }

        return $counts;
    }

    /**
     * Count active sites
     */
    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->where('s.isActive = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
