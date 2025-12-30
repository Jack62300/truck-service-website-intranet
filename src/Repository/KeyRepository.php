<?php

namespace App\Repository;

use App\Entity\Key;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class KeyRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Key::class);
    }

    public function findAllWithCurrentLoan(): array
    {
        return $this->createQueryBuilder('k')
            ->leftJoin('k.currentLoan', 'cl')
            ->addSelect('cl')
            ->orderBy('k.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findAllWithActiveLoan(): array
    {
        return $this->createQueryBuilder('k')
            ->leftJoin(
                'k.loans',
                'l',
                'WITH',
                'l.returnedAt IS NULL'
            )
            ->addSelect('l')
            ->orderBy('k.number', 'ASC')
            ->getQuery()
            ->getResult();
    }

}
