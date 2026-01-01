<?php

namespace App\Repository;

use App\Entity\MainLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MainLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MainLog::class);
    }

    public function findOpenForShift(\DateTimeImmutable $shiftStart, \DateTimeImmutable $shiftEnd, string $shiftName): ?MainLog
    {
        return $this->createQueryBuilder('m')
            ->where('m.shiftStartAt = :ss')
            ->andWhere('m.shiftEndAt = :se')
            ->andWhere('m.shiftName = :sn')
            ->andWhere('m.isClosed = false')
            ->setParameter('ss', $shiftStart)
            ->setParameter('se', $shiftEnd)
            ->setParameter('sn', $shiftName)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return MainLog[]
     */
    public function findAllOpen(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.isClosed = false')
            ->orderBy('m.shiftStartAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLatest(int $limit = 100): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.createdBy', 'cb')->addSelect('cb')
            ->leftJoin('m.closedBy', 'clb')->addSelect('clb')
            ->orderBy('m.shiftStartAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findClosedBefore(\DateTimeImmutable $before, int $limit = 500): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.entries', 'e')->addSelect('e')
            ->where('m.isClosed = true')
            ->andWhere('m.closedAt < :before')
            ->setParameter('before', $before)
            ->orderBy('m.closedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
