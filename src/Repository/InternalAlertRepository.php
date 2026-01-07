<?php

namespace App\Repository;

use App\Entity\InternalAlert;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<InternalAlert>
 */
class InternalAlertRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InternalAlert::class);
    }

    /**
     * Récupère toutes les alertes non lues
     *
     * @param User|null $targetUser Si spécifié, filtre par utilisateur cible
     * @return InternalAlert[]
     */
    public function findUnread(?User $targetUser = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->where('a.isRead = :false')
            ->setParameter('false', false)
            ->orderBy('a.createdAt', 'DESC');

        if ($targetUser) {
            $qb->andWhere('a.targetUser = :user OR a.targetUser IS NULL')
               ->setParameter('user', $targetUser);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte les alertes non lues
     */
    public function countUnread(?User $targetUser = null): int
    {
        $qb = $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.isRead = :false')
            ->setParameter('false', false);

        if ($targetUser) {
            $qb->andWhere('a.targetUser = :user OR a.targetUser IS NULL')
               ->setParameter('user', $targetUser);
        }

        return (int) $qb->getQuery()->getSingleScalarResult();
    }

    /**
     * Récupère les alertes récentes (lues et non lues)
     *
     * @param int $limit Nombre maximum d'alertes à retourner
     * @param User|null $targetUser Si spécifié, filtre par utilisateur cible
     * @return InternalAlert[]
     */
    public function findRecent(int $limit = 50, ?User $targetUser = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($targetUser) {
            $qb->where('a.targetUser = :user OR a.targetUser IS NULL')
               ->setParameter('user', $targetUser);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Récupère les alertes par type
     */
    public function findByType(string $type, int $limit = 20): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.type = :type')
            ->setParameter('type', $type)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les alertes critiques non lues
     */
    public function findCriticalUnread(?User $targetUser = null): array
    {
        $qb = $this->createQueryBuilder('a')
            ->where('a.isRead = :false')
            ->andWhere('a.priority = :critical')
            ->setParameter('false', false)
            ->setParameter('critical', 'critical')
            ->orderBy('a.createdAt', 'DESC');

        if ($targetUser) {
            $qb->andWhere('a.targetUser = :user OR a.targetUser IS NULL')
               ->setParameter('user', $targetUser);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Marque toutes les alertes comme lues pour un utilisateur
     */
    public function markAllAsRead(?User $targetUser = null): int
    {
        $qb = $this->createQueryBuilder('a')
            ->update()
            ->set('a.isRead', ':true')
            ->set('a.readAt', ':now')
            ->where('a.isRead = :false')
            ->setParameter('true', true)
            ->setParameter('false', false)
            ->setParameter('now', new \DateTimeImmutable());

        if ($targetUser) {
            $qb->andWhere('a.targetUser = :user OR a.targetUser IS NULL')
               ->setParameter('user', $targetUser);
        }

        return $qb->getQuery()->execute();
    }

    /**
     * Supprime les alertes lues de plus de X jours
     */
    public function deleteOldReadAlerts(int $daysOld = 30): int
    {
        $date = new \DateTimeImmutable(sprintf('-%d days', $daysOld));

        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.isRead = :true')
            ->andWhere('a.readAt < :date')
            ->setParameter('true', true)
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
