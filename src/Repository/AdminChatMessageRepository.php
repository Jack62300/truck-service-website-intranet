<?php

namespace App\Repository;

use App\Entity\AdminChatMessage;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AdminChatMessage>
 */
class AdminChatMessageRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AdminChatMessage::class);
    }

    /**
     * Récupère les N derniers messages du chat
     *
     * @return AdminChatMessage[]
     */
    public function findRecentMessages(int $limit = 50): array
    {
        return $this->createQueryBuilder('m')
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les messages après un certain ID (pour polling AJAX)
     *
     * @return AdminChatMessage[]
     */
    public function findMessagesAfterId(int $lastId): array
    {
        return $this->createQueryBuilder('m')
            ->where('m.id > :lastId')
            ->setParameter('lastId', $lastId)
            ->orderBy('m.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Nettoie les anciens messages (garde les 1000 derniers)
     */
    public function cleanOldMessages(int $keepLast = 1000): int
    {
        $qb = $this->createQueryBuilder('m')
            ->select('m.id')
            ->orderBy('m.createdAt', 'DESC')
            ->setMaxResults($keepLast);

        $idsToKeep = array_column($qb->getQuery()->getScalarResult(), 'id');

        if (empty($idsToKeep)) {
            return 0;
        }

        return $this->createQueryBuilder('m')
            ->delete()
            ->where('m.id NOT IN (:ids)')
            ->setParameter('ids', $idsToKeep)
            ->getQuery()
            ->execute();
    }
}
