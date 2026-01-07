<?php

namespace App\Repository;

use App\Entity\Consumable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Consumable>
 */
class ConsumableRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Consumable::class);
    }

    /**
     * Récupère tous les consommables actifs
     */
    public function findActive(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les consommables en alerte (stock bas)
     */
    public function findLowStock(): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.isActive = :active')
            ->andWhere('c.currentStock <= c.alertThreshold')
            ->andWhere('c.alertThreshold IS NOT NULL')
            ->setParameter('active', true)
            ->orderBy('c.currentStock', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les consommables par type
     */
    public function findByType(string $type): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.type = :type')
            ->andWhere('c.isActive = :active')
            ->setParameter('type', $type)
            ->setParameter('active', true)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les statistiques globales
     */
    public function getGlobalStats(): array
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COUNT(c.id) as total')
            ->addSelect('SUM(CASE WHEN c.currentStock <= c.alertThreshold AND c.alertThreshold IS NOT NULL THEN 1 ELSE 0 END) as lowStock')
            ->where('c.isActive = :active')
            ->setParameter('active', true);

        return $qb->getQuery()->getSingleResult();
    }
}
