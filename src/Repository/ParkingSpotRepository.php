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
        // totals occupés (on ne “compte” pas les camions déjà placés côté compteur manuel ;
        // ici on fait un total réel basé sur les entrées DB/occupation)
        $qb = $this->createQueryBuilder('s');

        $occupied = (int) $qb
            ->select('COUNT(s.id)')
            ->andWhere('s.plate IS NOT NULL')
            ->andWhere("TRIM(s.plate) <> ''")
            ->getQuery()->getSingleScalarResult();

        $qb2 = $this->createQueryBuilder('s');
        $frigoOccupied = (int) $qb2
            ->select('COUNT(s.id)')
            ->andWhere('s.isFrigo = :f')->setParameter('f', true)
            ->andWhere('s.plate IS NOT NULL')
            ->andWhere("TRIM(s.plate) <> ''")
            ->getQuery()->getSingleScalarResult();

        $standardOccupied = $occupied - $frigoOccupied;

        return [
            'standardOccupied' => max(0, $standardOccupied),
            'frigoOccupied' => max(0, $frigoOccupied),
            'globalOccupied' => max(0, $occupied),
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
