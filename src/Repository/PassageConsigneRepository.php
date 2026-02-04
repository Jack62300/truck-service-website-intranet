<?php

namespace App\Repository;

use App\Entity\PassageConsigne;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class PassageConsigneRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PassageConsigne::class);
    }

    public function findLatest(): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.createdBy', 'u')->addSelect('u')
            ->leftJoin('p.validations', 'v')->addSelect('v')
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findLatestBySector(string $sector): array
    {
        return $this->createQueryBuilder('p')
            ->leftJoin('p.createdBy', 'u')->addSelect('u')
            ->leftJoin('p.validations', 'v')->addSelect('v')
            ->where('p.sector = :sector')
            ->setParameter('sector', $sector)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findTodayConsignes(): array
    {
        $today = new \DateTime('today');
        $tomorrow = new \DateTime('tomorrow');

        return $this->createQueryBuilder('p')
            ->leftJoin('p.createdBy', 'u')->addSelect('u')
            ->leftJoin('p.validations', 'v')->addSelect('v')
            ->where('p.createdAt >= :today')
            ->andWhere('p.createdAt < :tomorrow')
            ->setParameter('today', $today)
            ->setParameter('tomorrow', $tomorrow)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Find unread consignes for a specific user (in their allowed sectors)
     */
    public function findUnreadByUser(\App\Entity\User $user): array
    {
        $sectors = $user->getAllowedSectors();
        if (empty($sectors)) {
            return [];
        }

        return $this->createQueryBuilder('p')
            ->leftJoin('p.createdBy', 'u')->addSelect('u')
            ->leftJoin('p.validations', 'v')->addSelect('v')
            ->where('p.sector IN (:sectors)')
            ->andWhere('NOT EXISTS (
                SELECT 1 FROM App\Entity\ConsigneValidation cv
                WHERE cv.consigne = p AND cv.user = :user
            )')
            ->setParameter('sectors', $sectors)
            ->setParameter('user', $user)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Count unread consignes for a specific user
     */
    public function countUnreadByUser(\App\Entity\User $user): int
    {
        $sectors = $user->getAllowedSectors();
        if (empty($sectors)) {
            return 0;
        }

        return (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.sector IN (:sectors)')
            ->andWhere('NOT EXISTS (
                SELECT 1 FROM App\Entity\ConsigneValidation cv
                WHERE cv.consigne = p AND cv.user = :user
            )')
            ->setParameter('sectors', $sectors)
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Find consignes by sector with pagination
     */
    public function findBySectorPaginated(string $sector, int $page = 1, int $limit = 20): array
    {
        $page = max(1, $page);
        $limit = max(1, min(100, $limit));
        $offset = ($page - 1) * $limit;

        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.createdBy', 'u')->addSelect('u')
            ->leftJoin('p.validations', 'v')->addSelect('v')
            ->where('p.sector = :sector')
            ->setParameter('sector', $sector)
            ->orderBy('p.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        $paginator = new Paginator($qb->getQuery(), true);
        $total = count($paginator);
        $pages = (int) max(1, (int) ceil($total / $limit));

        return [
            'items' => iterator_to_array($paginator),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'limit' => $limit,
        ];
    }
}
