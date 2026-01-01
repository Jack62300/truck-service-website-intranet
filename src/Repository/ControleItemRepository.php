<?php

namespace App\Repository;

use App\Entity\ControleItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ControleItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry) { parent::__construct($registry, ControleItem::class); }

    /** @return ControleItem[] */
    public function findActifsOrdered(): array
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.actif = :a')->setParameter('a', true)
            ->orderBy('i.position', 'ASC')
            ->addOrderBy('i.id', 'ASC')
            ->getQuery()->getResult();
    }
}
