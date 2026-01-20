<?php

namespace App\Repository;

use App\Entity\BonIntervention;
use App\Entity\Site;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BonIntervention>
 */
class BonInterventionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BonIntervention::class);
    }

    /**
     * Search bons with pagination and filters
     *
     * @return array{items: BonIntervention[], page: int, pages: int, total: int}
     */
    public function searchPaginated(
        ?string $query = null,
        ?string $status = null,
        ?string $interventionType = null,
        ?int $siteId = null,
        ?int $agentId = null,
        ?\DateTimeInterface $dateFrom = null,
        ?\DateTimeInterface $dateTo = null,
        int $page = 1,
        int $limit = 20
    ): array {
        $qb = $this->createQueryBuilder('b')
            ->leftJoin('b.site', 's')
            ->leftJoin('s.client', 'c')
            ->leftJoin('b.agent', 'a')
            ->addSelect('s', 'c', 'a')
            ->orderBy('b.date', 'DESC')
            ->addOrderBy('b.timeStart', 'DESC');

        if ($query !== null && $query !== '') {
            $qb->andWhere('b.reference LIKE :query OR s.name LIKE :query OR c.name LIKE :query OR a.prenom LIKE :query OR a.nom LIKE :query')
               ->setParameter('query', '%' . $query . '%');
        }

        if ($status !== null && $status !== '') {
            $qb->andWhere('b.status = :status')
               ->setParameter('status', $status);
        }

        if ($interventionType !== null && $interventionType !== '') {
            $qb->andWhere('b.interventionType = :interventionType')
               ->setParameter('interventionType', $interventionType);
        }

        if ($siteId !== null) {
            $qb->andWhere('s.id = :siteId')
               ->setParameter('siteId', $siteId);
        }

        if ($agentId !== null) {
            $qb->andWhere('a.id = :agentId')
               ->setParameter('agentId', $agentId);
        }

        if ($dateFrom !== null) {
            $qb->andWhere('b.date >= :dateFrom')
               ->setParameter('dateFrom', $dateFrom);
        }

        if ($dateTo !== null) {
            $qb->andWhere('b.date <= :dateTo')
               ->setParameter('dateTo', $dateTo);
        }

        // Count total
        $countQb = clone $qb;
        $countQb->select('COUNT(b.id)');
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
     * Find bons for a specific agent
     *
     * @return BonIntervention[]
     */
    public function findByAgent(User $agent, int $limit = 50): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.site', 's')
            ->leftJoin('s.client', 'c')
            ->addSelect('s', 'c')
            ->where('b.agent = :agent')
            ->setParameter('agent', $agent)
            ->orderBy('b.date', 'DESC')
            ->addOrderBy('b.timeStart', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find bons for a specific site
     *
     * @return BonIntervention[]
     */
    public function findBySite(Site $site, int $limit = 50): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.agent', 'a')
            ->addSelect('a')
            ->where('b.site = :site')
            ->setParameter('site', $site)
            ->orderBy('b.date', 'DESC')
            ->addOrderBy('b.timeStart', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Count bons by status
     *
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $results = $this->createQueryBuilder('b')
            ->select('b.status, COUNT(b.id) as cnt')
            ->groupBy('b.status')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['status']] = (int) $row['cnt'];
        }

        return $counts;
    }

    /**
     * Count bons by intervention type
     *
     * @return array<string, int>
     */
    public function countByType(): array
    {
        $results = $this->createQueryBuilder('b')
            ->select('b.interventionType, COUNT(b.id) as cnt')
            ->groupBy('b.interventionType')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($results as $row) {
            $counts[$row['interventionType']] = (int) $row['cnt'];
        }

        return $counts;
    }

    /**
     * Find recent bons
     *
     * @return BonIntervention[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('b')
            ->leftJoin('b.site', 's')
            ->leftJoin('s.client', 'c')
            ->leftJoin('b.agent', 'a')
            ->addSelect('s', 'c', 'a')
            ->orderBy('b.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find bons pending send
     *
     * @return BonIntervention[]
     */
    public function findPendingSend(): array
    {
        return $this->createQueryBuilder('b')
            ->where('b.status = :status')
            ->andWhere('b.recipientEmail IS NOT NULL')
            ->setParameter('status', BonIntervention::STATUS_COMPLETED)
            ->orderBy('b.date', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
