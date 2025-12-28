<?php

namespace App\Repository;

use App\Entity\TaskTemplate;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TaskTemplateRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TaskTemplate::class);
    }

    /** @return TaskTemplate[] */
    public function findActiveByShift(string $shift): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.active = 1')
            ->andWhere('t.shift = :shift')
            ->setParameter('shift', $shift)
            ->orderBy('t.plannedTime', 'ASC')
            ->addOrderBy('t.id', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
