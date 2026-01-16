<?php

namespace App\Repository;

use App\Entity\DriverBan;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DriverBan>
 */
class DriverBanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DriverBan::class);
    }

    /**
     * Trouve toutes les demandes en attente
     * @return DriverBan[]
     */
    public function findPending(): array
    {
        return $this->createQueryBuilder('db')
            ->leftJoin('db.createdBy', 'u')->addSelect('u')
            ->andWhere('db.status = :status')
            ->setParameter('status', DriverBan::STATUS_PENDING)
            ->orderBy('db.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les bannissements actifs (approuvés et non expirés)
     * @return DriverBan[]
     */
    public function findActive(): array
    {
        $now = new \DateTimeImmutable();

        return $this->createQueryBuilder('db')
            ->leftJoin('db.createdBy', 'u')->addSelect('u')
            ->andWhere('db.status = :status')
            ->andWhere('db.expiresAt IS NULL OR db.expiresAt > :now')
            ->setParameter('status', DriverBan::STATUS_APPROVED)
            ->setParameter('now', $now)
            ->orderBy('db.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les bannissements expirés à archiver
     * @return DriverBan[]
     */
    public function findExpired(): array
    {
        $now = new \DateTimeImmutable();

        return $this->createQueryBuilder('db')
            ->andWhere('db.status = :status')
            ->andWhere('db.expiresAt IS NOT NULL')
            ->andWhere('db.expiresAt <= :now')
            ->setParameter('status', DriverBan::STATUS_APPROVED)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les demandes d'un utilisateur
     * @return DriverBan[]
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('db')
            ->andWhere('db.createdBy = :user')
            ->setParameter('user', $user)
            ->orderBy('db.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche par plaque (insensible à la casse)
     * @return DriverBan[]
     */
    public function findByPlate(string $plate, bool $activeOnly = true): array
    {
        $qb = $this->createQueryBuilder('db')
            ->andWhere('LOWER(db.plate) LIKE LOWER(:plate)')
            ->setParameter('plate', '%' . $plate . '%')
            ->orderBy('db.createdAt', 'DESC');

        if ($activeOnly) {
            $now = new \DateTimeImmutable();
            $qb->andWhere('db.status = :status')
               ->andWhere('db.expiresAt IS NULL OR db.expiresAt > :now')
               ->setParameter('status', DriverBan::STATUS_APPROVED)
               ->setParameter('now', $now);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Vérifie si une plaque est actuellement bannie
     */
    public function isPlateCurrentlyBanned(string $plate): bool
    {
        $now = new \DateTimeImmutable();

        $count = $this->createQueryBuilder('db')
            ->select('COUNT(db.id)')
            ->andWhere('LOWER(db.plate) = LOWER(:plate)')
            ->andWhere('db.status = :status')
            ->andWhere('db.expiresAt IS NULL OR db.expiresAt > :now')
            ->setParameter('plate', $plate)
            ->setParameter('status', DriverBan::STATUS_APPROVED)
            ->setParameter('now', $now)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Trouve tous les bannissements avec filtres
     * @return DriverBan[]
     */
    public function findWithFilters(?string $status = null, ?string $plate = null): array
    {
        $qb = $this->createQueryBuilder('db')
            ->leftJoin('db.createdBy', 'u')->addSelect('u')
            ->leftJoin('db.validatedBy', 'v')->addSelect('v')
            ->orderBy('db.createdAt', 'DESC');

        if ($status) {
            $qb->andWhere('db.status = :status')
               ->setParameter('status', $status);
        }

        if ($plate) {
            $qb->andWhere('LOWER(db.plate) LIKE LOWER(:plate)')
               ->setParameter('plate', '%' . $plate . '%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Compte par statut (pour les filtres)
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        $result = $this->createQueryBuilder('db')
            ->select('db.status, COUNT(db.id) as count')
            ->groupBy('db.status')
            ->getQuery()
            ->getResult();

        $counts = [];
        foreach ($result as $row) {
            $counts[$row['status']] = (int) $row['count'];
        }

        return $counts;
    }
}
