<?php

namespace App\Repository;

use App\Entity\ChockLoan;
use App\Entity\Consumable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ChockLoan>
 */
class ChockLoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChockLoan::class);
    }

    /**
     * Trouve tous les prêts actifs (non retournés)
     * @return ChockLoan[]
     */
    public function findActiveLoans(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.loanedBy', 'u')->addSelect('u')
            ->leftJoin('c.consumable', 'co')->addSelect('co')
            ->where('c.status = :status')
            ->setParameter('status', ChockLoan::STATUS_LOANED)
            ->orderBy('c.loanedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve un prêt actif pour un emplacement spécifique
     */
    public function findActiveLoanForSpot(string $parkingArea, string $spotId): ?ChockLoan
    {
        return $this->createQueryBuilder('c')
            ->where('c.parkingArea = :parking')
            ->andWhere('c.spotId = :spotId')
            ->andWhere('c.status = :status')
            ->setParameter('parking', $parkingArea)
            ->setParameter('spotId', $spotId)
            ->setParameter('status', ChockLoan::STATUS_LOANED)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Trouve tous les prêts (historique complet) avec pagination
     * @return array{items: ChockLoan[], total: int, page: int, pages: int}
     */
    public function findAllPaginated(int $page = 1, int $limit = 50, ?string $statusFilter = null): array
    {
        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.loanedBy', 'u')->addSelect('u')
            ->leftJoin('c.returnedBy', 'r')->addSelect('r')
            ->leftJoin('c.consumable', 'co')->addSelect('co');

        if ($statusFilter !== null) {
            $qb->where('c.status = :status')
               ->setParameter('status', $statusFilter);
        }

        // Count total
        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(c.id)')->getQuery()->getSingleScalarResult();

        // Paginate
        $page = max(1, $page);
        $pages = max(1, (int) ceil($total / $limit));
        $offset = ($page - 1) * $limit;

        $items = $qb->orderBy('c.loanedAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Trouve les prêts par plaque d'immatriculation
     * @return ChockLoan[]
     */
    public function findByPlate(string $plate): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.loanedBy', 'u')->addSelect('u')
            ->leftJoin('c.returnedBy', 'r')->addSelect('r')
            ->where('c.plate = :plate')
            ->setParameter('plate', strtoupper(trim($plate)))
            ->orderBy('c.loanedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre total de calles actuellement prêtées
     */
    public function countTotalLoanedChocks(): int
    {
        return (int) $this->createQueryBuilder('c')
            ->select('SUM(c.quantity)')
            ->where('c.status = :status')
            ->setParameter('status', ChockLoan::STATUS_LOANED)
            ->getQuery()
            ->getSingleScalarResult() ?? 0;
    }

    /**
     * Statistiques des prêts
     */
    public function getStats(): array
    {
        $activeLoans = $this->createQueryBuilder('c')
            ->select('COUNT(c.id) as count, SUM(c.quantity) as totalChocks')
            ->where('c.status = :status')
            ->setParameter('status', ChockLoan::STATUS_LOANED)
            ->getQuery()
            ->getSingleResult();

        $totalReturned = $this->createQueryBuilder('c')
            ->select('COUNT(c.id)')
            ->where('c.status = :status')
            ->setParameter('status', ChockLoan::STATUS_RETURNED)
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'activeLoans' => (int) ($activeLoans['count'] ?? 0),
            'totalChocksLoaned' => (int) ($activeLoans['totalChocks'] ?? 0),
            'totalReturned' => (int) $totalReturned,
        ];
    }

    /**
     * Récupère les prêts récents (pour le tableau de bord)
     * @return ChockLoan[]
     */
    public function findRecent(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.loanedBy', 'u')->addSelect('u')
            ->leftJoin('c.returnedBy', 'r')->addSelect('r')
            ->orderBy('c.loanedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}
