<?php

namespace App\Repository;

use App\Entity\PushSubscription;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PushSubscription>
 */
class PushSubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PushSubscription::class);
    }

    /**
     * Trouve toutes les souscriptions actives
     * @return PushSubscription[]
     */
    public function findAllActive(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.isActive = :active')
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les souscriptions actives avec un token FCM
     * @return PushSubscription[]
     */
    public function findAllActiveWithFcmToken(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.isActive = :active')
            ->andWhere('p.fcmToken IS NOT NULL')
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve une souscription par endpoint
     */
    public function findByEndpoint(string $endpoint): ?PushSubscription
    {
        return $this->findOneBy(['endpoint' => $endpoint, 'isActive' => true]);
    }

    /**
     * Trouve une souscription par token FCM
     */
    public function findByFcmToken(string $fcmToken): ?PushSubscription
    {
        return $this->findOneBy(['fcmToken' => $fcmToken, 'isActive' => true]);
    }

    /**
     * Trouve les souscriptions d'un utilisateur
     * @return PushSubscription[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.user = :user')
            ->andWhere('p.isActive = :active')
            ->setParameter('user', $user)
            ->setParameter('active', true)
            ->getQuery()
            ->getResult();
    }

    /**
     * Désactive les vieilles souscriptions non utilisées (> 30 jours)
     */
    public function deactivateOldSubscriptions(): int
    {
        $date = new \DateTimeImmutable('-30 days');

        return $this->createQueryBuilder('p')
            ->update()
            ->set('p.isActive', ':inactive')
            ->where('p.lastUsedAt < :date OR (p.lastUsedAt IS NULL AND p.createdAt < :date)')
            ->setParameter('inactive', false)
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}
