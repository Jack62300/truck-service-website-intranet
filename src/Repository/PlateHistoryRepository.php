<?php

namespace App\Repository;

use App\Entity\PlateHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PlateHistory>
 */
class PlateHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlateHistory::class);
    }

    /**
     * Recherche les plaques commençant par le préfixe donné, triées par usage décroissant.
     *
     * @return PlateHistory[]
     */
    public function searchByPrefix(string $query, int $limit = 8): array
    {
        $query = mb_strtoupper(trim($query));

        if ($query === '') {
            return [];
        }

        return $this->createQueryBuilder('p')
            ->where('p.plate LIKE :prefix')
            ->setParameter('prefix', $query . '%')
            ->orderBy('p.usageCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Insère ou met à jour une plaque (incrémente usageCount, met à jour lastUsedAt).
     */
    public function upsert(string $plate): void
    {
        $plate = mb_strtoupper(trim($plate));

        if ($plate === '') {
            return;
        }

        $existing = $this->findOneBy(['plate' => $plate]);

        if ($existing) {
            $existing->incrementUsage();
        } else {
            $existing = new PlateHistory($plate);
            $this->getEntityManager()->persist($existing);
        }

        $this->getEntityManager()->flush();
    }
}
