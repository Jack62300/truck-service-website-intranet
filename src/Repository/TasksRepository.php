<?php

namespace App\Repository;

use App\Entity\Tasks;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class TasksRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Tasks::class);
    }

    /**
     * Liste “utilisateurs” : on cache tout ce qui est plus vieux que 7 jours.
     */
public function findVisibleForUsers(string $shift, \DateTimeImmutable $now): array
{
    $limit = $now->sub(new \DateInterval('P7D'));

    return $this->createQueryBuilder('t')
        ->andWhere('t.shift = :shift')
        ->andWhere('t.scheduledAt >= :limit')
        ->setParameter('shift', $shift)
        ->setParameter('limit', $limit)
        ->orderBy('t.scheduledAt', 'ASC')
        ->getQuery()
        ->getResult();
}

    /**
     * Admin : tout afficher (par shift si souhaité).
     */
    public function findAllForAdmin(?string $shift = null, ?string $date = null): array
        {
            $qb = $this->createQueryBuilder('t')
                ->orderBy('t.scheduledAt', 'ASC');

            if ($shift) {
                $qb
                    ->andWhere('t.shift = :shift')
                    ->setParameter('shift', $shift);
            }

            if ($date) {
                $start = new \DateTimeImmutable($date . ' 00:00:00');
                $end   = new \DateTimeImmutable($date . ' 23:59:59');

                $qb
                    ->andWhere('t.scheduledAt BETWEEN :start AND :end')
                    ->setParameter('start', $start)
                    ->setParameter('end', $end);
            }

            return $qb->getQuery()->getResult();
        }

    /**
     * Tâches candidates pour notifications / auto “NON FAIT”.
     * On prend les tâches non démarrées, non verrouillées.
     */
    public function findPendingNotStarted(): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.startedAt IS NULL')
            ->andWhere('t.locked = false')
            ->orderBy('t.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findVisibleForUsersPaginated(
    string $shift,
    \DateTimeImmutable $now,
    int $page,
    int $limit = 30
    ): array {
        $qb = $this->createQueryBuilder('t');

        $qb
            ->where('t.shift = :shift')
            ->setParameter('shift', $shift)

            // ⬆️ Tâches actives en haut / terminées en bas
            ->addSelect(
                "CASE 
                    WHEN t.technicalSummary IN ('TERMINEE', 'NON_FAIT') THEN 1
                    ELSE 0
                END AS HIDDEN priority"
            )
            ->orderBy('priority', 'ASC')
            ->addOrderBy('t.scheduledAt', 'ASC')

            ->setFirstResult(($page - 1) * $limit)
            ->setMaxResults($limit)
        ;

        $tasks = $qb->getQuery()->getResult();

        // Total pour pagination
        $countQb = $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.shift = :shift')
            ->setParameter('shift', $shift);

        $total = (int) $countQb->getQuery()->getSingleScalarResult();

        return [
            'tasks' => $tasks,
            'total' => $total,
            'pages' => (int) ceil($total / $limit),
            'page'  => $page,
        ];
    }
    public function countForRunDate(string $shift, \DateTimeImmutable $runDate): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.shift = :shift')
            ->andWhere('t.runDate = :runDate')
            ->setParameter('shift', $shift)
            ->setParameter('runDate', $runDate)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Remplace l’idée “visible pour users” : on filtre sur runDate.
     * IMPORTANT: tu gardes ton tri métier (à faire/en cours en haut, fini/non fait en bas).
     */
    public function findForUsersRunDate(string $shift, \DateTimeImmutable $runDate): array
    {
        // Tri: (1) EN COURS / A FAIRE en haut, (2) FINI / NON FAIT en bas
        // Ici on suppose que technicalSummary contient les états.
        return $this->createQueryBuilder('t')
            ->andWhere('t.shift = :shift')
            ->andWhere('t.runDate = :runDate')
            ->setParameter('shift', $shift)
            ->setParameter('runDate', $runDate)
            ->addOrderBy("
                CASE
                WHEN t.technicalSummary IN ('TERMINEE', 'NON_FAIT') THEN 1
                ELSE 0
                END
            ", 'ASC')
            ->addOrderBy('t.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findForAdminRunDate(?string $shift, ?\DateTimeImmutable $runDate): array
    {
        $qb = $this->createQueryBuilder('t');

        if ($shift) {
            $qb->andWhere('t.shift = :shift')->setParameter('shift', $shift);
        }
        if ($runDate) {
            $qb->andWhere('t.runDate = :runDate')->setParameter('runDate', $runDate);
        }

        return $qb->orderBy('t.runDate', 'DESC')
            ->addOrderBy('t.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findUnboardedForShift(string $shift): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.shift = :shift')
            ->andWhere('t.board IS NULL')
            ->setParameter('shift', $shift)
            ->orderBy('t.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findCurrentForShift(string $shift, ?\DateTimeImmutable $runDate = null): array
    {
        $qb = $this->createQueryBuilder('t')
            ->andWhere('t.shift = :shift')
            ->andWhere('t.board IS NULL')
            ->setParameter('shift', $shift);

        // Filtre par runDate si fourni
        if ($runDate !== null) {
            $qb->andWhere('t.runDate = :runDate')
               ->setParameter('runDate', $runDate);
        }

        return $qb
            ->addOrderBy("
                CASE
                    WHEN t.technicalSummary IN ('TERMINEE', 'NON_FAIT') THEN 1
                    ELSE 0
                END
            ", 'ASC')
            ->addOrderBy('t.scheduledAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function countCurrentForShift(string $shift, \DateTimeImmutable $runDate): int
    {
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->andWhere('t.shift = :shift')
            ->andWhere('t.runDate = :runDate')
            ->setParameter('shift', $shift)
            ->setParameter('runDate', $runDate->format('Y-m-d'))
            ->getQuery()
            ->getSingleScalarResult();
    }

}
