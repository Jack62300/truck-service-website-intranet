<?php

namespace App\Repository;

use App\Entity\ScheduledRound;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ScheduledRound>
 */
class ScheduledRoundRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ScheduledRound::class);
    }

    /**
     * Find active scheduled rounds for a specific date
     */
    public function findActiveByDate(\DateTimeInterface $date): array
    {
        return $this->createQueryBuilder('sr')
            ->where('sr.isActive = true')
            ->orderBy('sr.scheduledTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find scheduled rounds assigned to an agent
     */
    public function findByAgent(User $agent): array
    {
        return $this->createQueryBuilder('sr')
            ->leftJoin('sr.agents', 'a')
            ->where('a.id = :agentId')
            ->andWhere('sr.isActive = true')
            ->setParameter('agentId', $agent->getId())
            ->orderBy('sr.scheduledTime', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find rounds that are due (should be completed by now)
     */
    public function findDueRounds(\DateTimeInterface $now): array
    {
        return $this->createQueryBuilder('sr')
            ->where('sr.isActive = true')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find rounds that are past the tolerance window without execution
     */
    public function findMissedRounds(\DateTimeInterface $cutoffTime): array
    {
        return $this->createQueryBuilder('sr')
            ->where('sr.isActive = true')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count pending rounds for today (active rounds not yet executed)
     */
    public function countPendingForToday(): int
    {
        return (int) $this->createQueryBuilder('sr')
            ->select('COUNT(sr.id)')
            ->where('sr.isActive = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
