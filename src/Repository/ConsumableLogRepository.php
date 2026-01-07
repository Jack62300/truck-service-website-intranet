<?php

namespace App\Repository;

use App\Entity\Consumable;
use App\Entity\ConsumableLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ConsumableLog>
 */
class ConsumableLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ConsumableLog::class);
    }

    /**
     * Récupère les derniers logs
     */
    public function findRecent(int $limit = 50): array
    {
        return $this->createQueryBuilder('cl')
            ->join('cl.consumable', 'c')
            ->join('cl.author', 'a')
            ->orderBy('cl.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les logs pour un consommable spécifique
     */
    public function findByConsumable(Consumable $consumable, int $limit = null): array
    {
        $qb = $this->createQueryBuilder('cl')
            ->where('cl.consumable = :consumable')
            ->setParameter('consumable', $consumable)
            ->orderBy('cl.createdAt', 'DESC');

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Récupère les statistiques d'utilisation par consommable
     */
    public function getUsageStats(Consumable $consumable, \DateTimeInterface $startDate = null, \DateTimeInterface $endDate = null): array
    {
        $qb = $this->createQueryBuilder('cl')
            ->select('SUM(cl.quantity) as totalUsage')
            ->addSelect('COUNT(cl.id) as usageCount')
            ->addSelect('AVG(cl.quantity) as avgUsage')
            ->where('cl.consumable = :consumable')
            ->andWhere('cl.action = :action')
            ->setParameter('consumable', $consumable)
            ->setParameter('action', 'usage');

        if ($startDate) {
            $qb->andWhere('cl.createdAt >= :startDate')
               ->setParameter('startDate', $startDate);
        }

        if ($endDate) {
            $qb->andWhere('cl.createdAt <= :endDate')
               ->setParameter('endDate', $endDate);
        }

        return $qb->getQuery()->getSingleResult();
    }

    /**
     * Récupère les utilisations groupées par jour
     */
    public function getUsageByDay(Consumable $consumable, int $days = 30): array
    {
        $startDate = new \DateTimeImmutable("-{$days} days");

        // Utiliser une requête SQL native car DATE() n'est pas supporté en DQL
        $conn = $this->getEntityManager()->getConnection();

        $sql = "
            SELECT
                DATE(cl.created_at) as day,
                SUM(cl.quantity) as totalQuantity,
                COUNT(cl.id) as count
            FROM consumable_logs cl
            WHERE cl.consumable_id = :consumable_id
            AND cl.action = :action
            AND cl.created_at >= :start_date
            GROUP BY DATE(cl.created_at)
            ORDER BY day DESC
        ";

        $stmt = $conn->prepare($sql);
        $result = $stmt->executeQuery([
            'consumable_id' => $consumable->getId(),
            'action' => 'usage',
            'start_date' => $startDate->format('Y-m-d H:i:s'),
        ]);

        return $result->fetchAllAssociative();
    }

    /**
     * Récupère tous les logs pour l'export PDF
     */
    public function findAllForExport(): array
    {
        return $this->createQueryBuilder('cl')
            ->join('cl.consumable', 'c')
            ->join('cl.author', 'a')
            ->orderBy('c.name', 'ASC')
            ->addOrderBy('cl.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
