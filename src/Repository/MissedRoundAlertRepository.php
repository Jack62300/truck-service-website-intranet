<?php

namespace App\Repository;

use App\Entity\MissedRoundAlert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MissedRoundAlert>
 */
class MissedRoundAlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MissedRoundAlert::class);
    }

    /**
     * Find all unresolved alerts
     */
    public function findUnresolved(): array
    {
        return $this->createQueryBuilder('mra')
            ->where('mra.resolvedAt IS NULL')
            ->orderBy('mra.alertSentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find alerts for a specific date
     */
    public function findByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('mra')
            ->where('mra.missedDate = :date')
            ->setParameter('date', $date)
            ->orderBy('mra.alertSentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find recent alerts (last N days)
     */
    public function findRecentAlerts(int $days = 7): array
    {
        $cutoffDate = new \DateTimeImmutable("-$days days");

        return $this->createQueryBuilder('mra')
            ->where('mra.missedDate >= :cutoffDate')
            ->setParameter('cutoffDate', $cutoffDate)
            ->orderBy('mra.missedDate', 'DESC')
            ->addOrderBy('mra.alertSentAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
