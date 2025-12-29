<?php

namespace App\Repository;

use App\Entity\ShiftOverride;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ShiftOverrideRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShiftOverride::class);
    }

    public function findOneFor(\DateTimeImmutable $date, string $shift): ?ShiftOverride
    {
        return $this->findOneBy([
            'overrideDate' => $date,
            'shift'        => $shift,
        ]);
    }
}
