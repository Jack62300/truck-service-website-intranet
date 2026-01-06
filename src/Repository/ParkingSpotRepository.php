<?php

namespace App\Repository;

use App\Entity\ParkingSpot;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class ParkingSpotRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ParkingSpot::class);
    }

    /** @return array<string, ParkingSpot[]> */
    public function findAllGroupedByParking(): array
    {
        $spots = $this->createQueryBuilder('s')
            ->orderBy('s.parking', 'ASC')
            ->addOrderBy('s.number', 'ASC')
            ->getQuery()
            ->getResult();

        $out = ['P1' => [], 'P2' => []];
        foreach ($spots as $s) {
            $out[$s->getParking()][] = $s;
        }
        return $out;
    }

    public function getTotals(): array
    {
        $occupied = (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.plate IS NOT NULL')
            ->andWhere("TRIM(s.plate) <> ''")
            ->getQuery()
            ->getSingleScalarResult();

        $frigoOccupied = (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.parking = :p2')
            ->andWhere('s.isFrigo = true')
            ->andWhere('s.plate IS NOT NULL')
            ->andWhere("TRIM(s.plate) <> ''")
            ->setParameter('p2', 'P2')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'standardOccupied' => max(0, $occupied - $frigoOccupied),
            'frigoOccupied'    => $frigoOccupied,
            'globalOccupied'   => $occupied,
        ];
    }

    /** @return array<int, array{company:string, count:int}> */
    public function countOccupiedByCompany(): array
    {
        // compagnie null/'' => 'Autre'
        $rows = $this->createQueryBuilder('s')
            ->select("COALESCE(NULLIF(TRIM(s.company), ''), 'Autre') AS company, COUNT(s.id) AS cnt")
            ->andWhere('s.plate IS NOT NULL')
            ->andWhere("TRIM(s.plate) <> ''")
            ->groupBy('company')
            ->orderBy('cnt', 'DESC')
            ->getQuery()
            ->getArrayResult();

        return array_map(fn($r) => ['company' => $r['company'], 'count' => (int)$r['cnt']], $rows);
    }

    public function countCales(): int
    {
        return (int) $this->createQueryBuilder('s')
            ->select('COUNT(s.id)')
            ->andWhere('s.isCalle = true')
            ->getQuery()
            ->getSingleScalarResult();
    }
}
