<?php

namespace App\Repository;

use App\Entity\NotificationPush;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<NotificationPush>
 */
class NotificationPushRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, NotificationPush::class);
    }

    /**
     * Trouve les notifications actives pour un utilisateur
     * @return NotificationPush[]
     */
    public function findActiveForUser(\App\Entity\User $user): array
    {
        $qb = $this->createQueryBuilder('n')
            ->leftJoin('n.reads', 'r', 'WITH', 'r.user = :user')
            ->where('n.isActive = true')
            ->andWhere('r.id IS NULL') // Pas encore lue
            ->andWhere('(n.expiresAt IS NULL OR n.expiresAt > :now)')
            ->andWhere('(n.type = :typeGeneral OR (n.type = :typeSpecific AND n.targetUser = :user))')
            ->setParameter('user', $user)
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('typeGeneral', NotificationPush::TYPE_GENERAL)
            ->setParameter('typeSpecific', NotificationPush::TYPE_SPECIFIC)
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $qb;
    }

    /**
     * Trouve toutes les notifications actives avec leurs stats de lecture
     * @return NotificationPush[]
     */
    public function findAllActiveWithStats(): array
    {
        return $this->createQueryBuilder('n')
            ->where('n.isActive = true')
            ->andWhere('(n.expiresAt IS NULL OR n.expiresAt > :now)')
            ->setParameter('now', new \DateTimeImmutable())
            ->orderBy('n.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques d'une notification (nombre de lus/non lus)
     */
    public function getNotificationStats(NotificationPush $notification): array
    {
        if ($notification->getType() === NotificationPush::TYPE_GENERAL) {
            $totalUsers = $this->getEntityManager()
                ->getRepository(\App\Entity\User::class)
                ->count(['isActive' => true]);

            $readCount = count($notification->getReads());

            return [
                'total' => $totalUsers,
                'read' => $readCount,
                'unread' => $totalUsers - $readCount,
            ];
        } else {
            // Spécifique : 1 utilisateur
            return [
                'total' => 1,
                'read' => $notification->getReads()->count(),
                'unread' => $notification->getReads()->isEmpty() ? 1 : 0,
            ];
        }
    }
}
