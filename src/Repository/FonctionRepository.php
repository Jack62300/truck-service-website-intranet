<?php

namespace App\Repository;

use App\Entity\Fonction;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class FonctionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Fonction::class);
    }

    /**
     * Fonctions actives uniquement (pour formulaires)
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('f')
            ->andWhere('f.active = true')
            ->orderBy('f.label', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
