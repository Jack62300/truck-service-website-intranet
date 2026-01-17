<?php

namespace App\Repository;

use App\Entity\ActionLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ActionLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ActionLog::class);
    }

    public function save(ActionLog $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Récupère les logs paginés avec filtres
     */
    public function findWithFilters(
        ?string $actionType = null,
        ?bool $isAdmin = null,
        ?int $userId = null,
        int $limit = 100,
        int $offset = 0
    ): array {
        $qb = $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset);

        if ($actionType) {
            // Support pour le filtre "nicolin" qui matche tous les types nicolin_count_*
            if ($actionType === 'nicolin') {
                $qb->andWhere('a.actionType LIKE :actionType')
                   ->setParameter('actionType', 'nicolin_count_%');
            } else {
                $qb->andWhere('a.actionType = :actionType')
                   ->setParameter('actionType', $actionType);
            }
        }

        if ($isAdmin !== null) {
            $qb->andWhere('a.isAdmin = :isAdmin')
               ->setParameter('isAdmin', $isAdmin);
        }

        if ($userId) {
            $qb->andWhere('a.user = :userId')
               ->setParameter('userId', $userId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte les logs avec filtres
     */
    public function countWithFilters(
        ?string $actionType = null,
        ?bool $isAdmin = null,
        ?int $userId = null
    ): int {
        $qb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)');

        if ($actionType) {
            // Support pour le filtre "nicolin" qui matche tous les types nicolin_count_*
            if ($actionType === 'nicolin') {
                $qb->andWhere('a.actionType LIKE :actionType')
                   ->setParameter('actionType', 'nicolin_count_%');
            } else {
                $qb->andWhere('a.actionType = :actionType')
                   ->setParameter('actionType', $actionType);
            }
        }

        if ($isAdmin !== null) {
            $qb->andWhere('a.isAdmin = :isAdmin')
               ->setParameter('isAdmin', $isAdmin);
        }

        if ($userId) {
            $qb->andWhere('a.user = :userId')
               ->setParameter('userId', $userId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Récupère les statistiques par type d'action
     */
    public function getStatsByActionType(): array
    {
        return $this->createQueryBuilder('a')
            ->select('a.actionType, COUNT(a.id) as count')
            ->groupBy('a.actionType')
            ->orderBy('count', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Supprime les logs de plus de X jours
     */
    public function deleteOlderThan(int $days): int
    {
        $date = new \DateTime("-{$days} days");

        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.createdAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
