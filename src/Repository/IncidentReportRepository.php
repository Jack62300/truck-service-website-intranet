<?php

namespace App\Repository;

use App\Entity\IncidentReport;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class IncidentReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, IncidentReport::class);
    }

    public function findLatest(int $limit = 50): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.author', 'a')->addSelect('a')
            ->orderBy('r.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    public function findExpired(\DateTimeImmutable $before, int $limit = 200): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.photos', 'p')->addSelect('p')
            ->where('r.createdAt < :before')
            ->setParameter('before', $before)
            ->orderBy('r.createdAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
