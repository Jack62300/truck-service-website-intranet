<?php

namespace App\Repository;

use App\Entity\EntryLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<EntryLog>
 */
class EntryLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, EntryLog::class);
    }

    public function findPresent()
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.present = true')
            ->orderBy('e.dateEntree', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
