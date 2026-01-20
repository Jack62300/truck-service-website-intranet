<?php

namespace App\Repository;

use App\Entity\PanicAlert;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PanicAlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PanicAlert::class);
    }

    public function findLatest(int $limit = 50): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.triggeredBy', 'u')->addSelect('u')
            ->orderBy('p.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findActive(): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.triggeredBy', 'u')->addSelect('u')
            ->andWhere('p.isActive = true')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count active panic alerts
     */
    public function countActive(): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.isActive = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
