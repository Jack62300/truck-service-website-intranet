<?php

namespace App\Repository;

use App\Entity\TaskRun;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;

class TaskRunRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TaskRun::class);
    }

    /**
     * Vue USER: Runs d’un businessDate + shift, tri métier:
     * - “actives/à faire/en cours” en haut
     * - “terminées ou non fait” en bas
     */
    public function findVisibleForUsersPaginated(
        string $shift,
        \DateTimeImmutable $businessDate,
        int $page,
        int $limit
    ): array {
        $offset = ($page - 1) * $limit;

        // Tri: on remonte d'abord celles qui ne sont PAS terminées/non-fait
        // (FAIT + NON_FAIT en bas)
        $qb = $this->createQueryBuilder('r')
            ->andWhere('r.shift = :shift')
            ->andWhere('r.businessDate = :bd')
            ->setParameter('shift', $shift)
            ->setParameter('bd', $businessDate->format('Y-m-d'))
            ->addSelect("
                CASE
                    WHEN r.technicalSummary IN ('FAIT','NON_FAIT') THEN 1
                    ELSE 0
                END AS HIDDEN sort_done
            ")
            ->orderBy('sort_done', 'ASC')
            ->addOrderBy('r.scheduledAt', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery());
        $total = count($paginator);
        $pages = (int) max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator, false),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /**
     * Vue ADMIN: historique filtré par date (optionnel) et shift (optionnel)
     */
    public function findAllForAdmin(?string $shift, ?string $dateYmd): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.template', 't')->addSelect('t')
            ->orderBy('r.businessDate', 'DESC')
            ->addOrderBy('r.scheduledAt', 'ASC');

        if ($shift) {
            $qb->andWhere('r.shift = :shift')->setParameter('shift', $shift);
        }

        if ($dateYmd) {
            $qb->andWhere('r.businessDate = :bd')->setParameter('bd', $dateYmd);
        }

        return $qb->getQuery()->getResult();
    }

    public function existsForDayAndShift(\DateTimeImmutable $businessDate, string $shift): bool
    {
        $count = (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->andWhere('r.businessDate = :bd')
            ->andWhere('r.shift = :shift')
            ->setParameter('bd', $businessDate->format('Y-m-d'))
            ->setParameter('shift', $shift)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }
}
