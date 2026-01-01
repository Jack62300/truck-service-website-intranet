<?php

namespace App\Repository;

use App\Entity\ControleVehicule;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ControleVehiculeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, ControleVehicule::class); }

    /** @return ControleVehicule[] */
    public function findLatest(int $limit = 50): array
    {
        return $this->createQueryBuilder('c')
            ->orderBy('c.dateControle', 'DESC')
            ->addOrderBy('c.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }
}
