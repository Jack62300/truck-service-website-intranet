<?php

namespace App\Repository;

use App\Entity\Checkpoint;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Checkpoint>
 */
class CheckpointRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Checkpoint::class);
    }

    /**
     * Find checkpoint by unique identifier
     */
    public function findByIdentifier(string $identifier): ?Checkpoint
    {
        return $this->findOneBy(['identifier' => $identifier]);
    }

    /**
     * Find checkpoints by type
     */
    public function findByType(string $type): array
    {
        return $this->findBy(['type' => $type], ['label' => 'ASC']);
    }

    /**
     * Find checkpoints not assigned to any route
     */
    public function findUnassigned(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.routeCheckpoints', 'rc')
            ->where('rc.id IS NULL')
            ->orderBy('c.label', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Search checkpoints by label
     */
    public function searchByLabel(string $query): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.label LIKE :query OR c.identifier LIKE :query')
            ->setParameter('query', '%' . $query . '%')
            ->orderBy('c.label', 'ASC')
            ->setMaxResults(20)
            ->getQuery()
            ->getResult();
    }
}
