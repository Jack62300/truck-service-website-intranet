<?php

namespace App\Repository;

use App\Entity\QuickAccessButton;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<QuickAccessButton>
 */
class QuickAccessButtonRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, QuickAccessButton::class);
    }

    /**
     * Récupère tous les boutons actifs triés par position
     * @return QuickAccessButton[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('q')
            ->andWhere('q.isActive = :active')
            ->setParameter('active', true)
            ->orderBy('q.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère tous les boutons triés par position
     * @return QuickAccessButton[]
     */
    public function findAllOrdered(): array
    {
        return $this->createQueryBuilder('q')
            ->orderBy('q.position', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère la position maximale
     */
    public function getMaxPosition(): int
    {
        $result = $this->createQueryBuilder('q')
            ->select('MAX(q.position)')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int) $result : 0;
    }
}
