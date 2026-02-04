<?php

namespace App\Repository;

use App\Entity\MainLog;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class MainLogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MainLog::class);
    }

    public function findOpenForShift(\DateTimeImmutable $shiftStart, \DateTimeImmutable $shiftEnd, string $shiftName): ?MainLog
    {
        return $this->createQueryBuilder('m')
            ->where('m.shiftStartAt = :ss')
            ->andWhere('m.shiftEndAt = :se')
            ->andWhere('m.shiftName = :sn')
            ->andWhere('m.isClosed = false')
            ->setParameter('ss', $shiftStart)
            ->setParameter('se', $shiftEnd)
            ->setParameter('sn', $shiftName)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return MainLog[]
     */
    public function findAllOpen(): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.isClosed = false')
            ->orderBy('m.shiftStartAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLatest(int $limit = 100): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.createdBy', 'cb')->addSelect('cb')
            ->leftJoin('m.closedBy', 'clb')->addSelect('clb')
            ->leftJoin('m.entries', 'e')->addSelect('e')
            ->orderBy('m.shiftStartAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function findClosedBefore(\DateTimeImmutable $before, int $limit = 500): array
    {
        return $this->createQueryBuilder('m')
            ->leftJoin('m.entries', 'e')->addSelect('e')
            ->where('m.isClosed = true')
            ->andWhere('m.closedAt < :before')
            ->setParameter('before', $before)
            ->orderBy('m.closedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Find main logs with pagination
     * @return array{items: MainLog[], total: int, page: int, pages: int, limit: int}
     */
    public function findPaginated(int $page = 1, int $limit = 20, ?bool $onlyClosed = null): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('m')
            ->leftJoin('m.createdBy', 'cb')->addSelect('cb')
            ->leftJoin('m.closedBy', 'clb')->addSelect('clb');

        if ($onlyClosed === true) {
            $qb->andWhere('m.isClosed = true');
        } elseif ($onlyClosed === false) {
            $qb->andWhere('m.isClosed = false');
        }

        $qb->orderBy('m.shiftStartAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }
}
