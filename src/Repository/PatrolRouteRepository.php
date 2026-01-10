<?php

namespace App\Repository;

use App\Entity\PatrolRoute;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PatrolRoute>
 */
class PatrolRouteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PatrolRoute::class);
    }

    /**
     * Find all active routes
     */
    public function findAllActive(): array
    {
        return $this->findBy(['isActive' => true], ['name' => 'ASC']);
    }

    /**
     * Find route with eager-loaded checkpoints
     */
    public function findWithCheckpoints(int $id): ?PatrolRoute
    {
        return $this->createQueryBuilder('pr')
            ->leftJoin('pr.routeCheckpoints', 'rc')->addSelect('rc')
            ->leftJoin('rc.checkpoint', 'c')->addSelect('c')
            ->where('pr.id = :id')
            ->setParameter('id', $id)
            ->orderBy('rc.sequenceOrder', 'ASC')
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Find routes for dropdown (id/name pairs)
     */
    public function findForDropdown(): array
    {
        $routes = $this->findBy(['isActive' => true], ['name' => 'ASC']);
        $result = [];
        foreach ($routes as $route) {
            $result[$route->getId()] = $route->getName();
        }
        return $result;
    }
}
