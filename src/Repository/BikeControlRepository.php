<?php

namespace App\Repository;

use App\Entity\BikeControl;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BikeControl>
 */
class BikeControlRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BikeControl::class);
    }

    /**
     * Trouve tous les contrôles d'une session
     */
    public function findBySession(string $sessionId): array
    {
        return $this->createQueryBuilder('bc')
            ->andWhere('bc.sessionId = :sessionId')
            ->setParameter('sessionId', $sessionId)
            ->orderBy('bc.bikeNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les sessions de contrôle groupées par date
     */
    public function findSessionsGrouped(int $limit = 50): array
    {
        $results = $this->createQueryBuilder('bc')
            ->select('bc.sessionId, bc.controlDate, bc.shift, MIN(bc.controlledAt) as startedAt')
            ->addSelect('COUNT(bc.id) as totalBikes')
            ->addSelect('SUM(CASE WHEN bc.status = :ok THEN 1 ELSE 0 END) as okCount')
            ->addSelect('SUM(CASE WHEN bc.status = :issues THEN 1 ELSE 0 END) as issuesCount')
            ->addSelect('MAX(bc.closedAt) as closedAt')
            ->leftJoin('bc.controlledBy', 'u')
            ->addSelect('u.prenom, u.nom')
            ->setParameter('ok', BikeControl::STATUS_OK)
            ->setParameter('issues', BikeControl::STATUS_ISSUES)
            ->groupBy('bc.sessionId, bc.controlDate, bc.shift, u.prenom, u.nom')
            ->orderBy('startedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return $results;
    }

    /**
     * Trouve les contrôles d'aujourd'hui
     */
    public function findTodayControls(): array
    {
        $today = new \DateTime('today');

        return $this->createQueryBuilder('bc')
            ->andWhere('bc.controlDate = :today')
            ->setParameter('today', $today)
            ->orderBy('bc.controlledAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Vérifie si un vélo a déjà été contrôlé aujourd'hui pour un poste donné
     */
    public function findTodayControlForBike(int $bikeNumber, string $shift): ?BikeControl
    {
        $today = new \DateTime('today');

        return $this->createQueryBuilder('bc')
            ->andWhere('bc.controlDate = :today')
            ->andWhere('bc.bikeNumber = :bikeNumber')
            ->andWhere('bc.shift = :shift')
            ->andWhere('bc.status != :pending')
            ->setParameter('today', $today)
            ->setParameter('bikeNumber', $bikeNumber)
            ->setParameter('shift', $shift)
            ->setParameter('pending', BikeControl::STATUS_PENDING)
            ->orderBy('bc.controlledAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Compte les vélos avec problèmes non résolus
     */
    public function countBikesWithIssues(): int
    {
        return $this->createQueryBuilder('bc')
            ->select('COUNT(DISTINCT bc.bikeNumber)')
            ->andWhere('bc.status = :issues')
            ->setParameter('issues', BikeControl::STATUS_ISSUES)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Trouve le dernier contrôle pour chaque vélo
     */
    public function findLatestControlPerBike(): array
    {
        $subQuery = $this->createQueryBuilder('bc2')
            ->select('MAX(bc2.id)')
            ->where('bc2.bikeNumber = bc.bikeNumber')
            ->andWhere('bc2.status != :pending')
            ->getDQL();

        return $this->createQueryBuilder('bc')
            ->andWhere('bc.id IN (' . $subQuery . ')')
            ->setParameter('pending', BikeControl::STATUS_PENDING)
            ->orderBy('bc.bikeNumber', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve l'historique des contrôles
     */
    public function findHistory(int $page = 1, int $limit = 20): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('bc')
            ->leftJoin('bc.controlledBy', 'u')
            ->addSelect('u')
            ->andWhere('bc.status != :pending')
            ->setParameter('pending', BikeControl::STATUS_PENDING)
            ->orderBy('bc.controlledAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function save(BikeControl $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(BikeControl $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
