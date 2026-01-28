<?php

namespace App\Repository;

use App\Entity\BlockageType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class BlockageTypeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BlockageType::class);
    }

    /**
     * @return BlockageType[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('bt')
            ->andWhere('bt.isActive = true')
            ->orderBy('bt.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
