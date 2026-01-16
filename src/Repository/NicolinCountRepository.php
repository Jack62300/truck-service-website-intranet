<?php

namespace App\Repository;

use App\Entity\NicolinCount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NicolinCount>
 */
class NicolinCountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NicolinCount::class);
    }

    /**
     * Trouve les comptages les plus récents
     *
     * @return NicolinCount[]
     */
    public function findLatest(int $limit = 50): array
    {
        return $this->createQueryBuilder('n')
            ->orderBy('n.year', 'DESC')
            ->addOrderBy('n.week', 'DESC')
            ->addOrderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les comptages par année
     *
     * @return NicolinCount[]
     */
    public function findByYear(int $year): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.year = :year')
            ->setParameter('year', $year)
            ->orderBy('n.week', 'DESC')
            ->addOrderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les comptages par année et semaine
     *
     * @return NicolinCount[]
     */
    public function findByYearAndWeek(int $year, int $week): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.year = :year')
            ->andWhere('n.week = :week')
            ->setParameter('year', $year)
            ->setParameter('week', $week)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les comptages en attente de validation Nicolin
     *
     * @return NicolinCount[]
     */
    public function findPendingNicolinValidation(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_VALIDATED)
            ->orderBy('n.year', 'DESC')
            ->addOrderBy('n.week', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les comptages brouillons
     *
     * @return NicolinCount[]
     */
    public function findDrafts(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_DRAFT)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les comptages complétés
     *
     * @return NicolinCount[]
     */
    public function findCompleted(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_COMPLETED)
            ->orderBy('n.year', 'DESC')
            ->addOrderBy('n.week', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les comptages en attente (brouillons + validés sans total Nicolin)
     */
    public function countPending(): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.status IN (:statuses)')
            ->setParameter('statuses', [NicolinCount::STATUS_DRAFT, NicolinCount::STATUS_VALIDATED])
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouve les années disponibles pour le filtre
     *
     * @return int[]
     */
    public function findAvailableYears(): array
    {
        $result = $this->createQueryBuilder('n')
            ->select('DISTINCT n.year')
            ->orderBy('n.year', 'DESC')
            ->getQuery()
            ->getScalarResult();

        return array_column($result, 'year');
    }

    /**
     * Trouve un comptage existant pour une semaine donnée
     */
    public function findExistingForWeek(int $year, int $week): ?NicolinCount
    {
        return $this->createQueryBuilder('n')
            ->where('n.year = :year')
            ->andWhere('n.week = :week')
            ->setParameter('year', $year)
            ->setParameter('week', $week)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Statistiques pour le dashboard
     *
     * @return array{total: int, drafts: int, validated: int, completed: int}
     */
    public function getStats(): array
    {
        $qb = $this->createQueryBuilder('n');

        $total = (int) $qb->select('COUNT(n.id)')
            ->getQuery()
            ->getSingleScalarResult();

        $drafts = (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_DRAFT)
            ->getQuery()
            ->getSingleScalarResult();

        $validated = (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_VALIDATED)
            ->getQuery()
            ->getSingleScalarResult();

        $completed = (int) $this->createQueryBuilder('n')
            ->select('COUNT(n.id)')
            ->where('n.status = :status')
            ->setParameter('status', NicolinCount::STATUS_COMPLETED)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'total' => $total,
            'drafts' => $drafts,
            'validated' => $validated,
            'completed' => $completed,
        ];
    }
}
