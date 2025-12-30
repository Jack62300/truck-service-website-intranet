<?php

namespace App\Repository;

use App\Entity\PlanningShift;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class PlanningShiftRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PlanningShift::class);
    }

    /**
     * @return PlanningShift[]
     */
    public function findFiltered(
        ?User $agent,
        ?\DateTimeInterface $from,
        ?\DateTimeInterface $to,
        ?string $site,
        ?string $poste,
        ?string $statut
    ): array {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.agent', 'u')->addSelect('u');

        if ($agent) {
            $qb->andWhere('p.agent = :agent')->setParameter('agent', $agent);
        }
        if ($from) {
            $qb->andWhere('p.startAt >= :from')->setParameter('from', $from);
        }
        if ($to) {
            $qb->andWhere('p.endAt <= :to')->setParameter('to', $to);
        }
        if ($site) {
            $qb->andWhere('p.site = :site')->setParameter('site', $site);
        }
        if ($poste) {
            $qb->andWhere('p.poste = :poste')->setParameter('poste', $poste);
        }
        if ($statut) {
            $qb->andWhere('p.statut = :statut')->setParameter('statut', $statut);
        }

        return $qb->orderBy('p.startAt', 'ASC')->getQuery()->getResult();
    }

    public function findBetween(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();
    }

    public function findForUserBetween(
    User $user,
    \DateTimeInterface $start,
    \DateTimeInterface $end
    ): array {
        return $this->createQueryBuilder('p')
            ->andWhere('p.user = :user')
            ->andWhere('p.startAt < :end')
            ->andWhere('p.endAt > :start')
            ->setParameter('user', $user)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('p.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findForAgentBetween(
    User $agent,
    \DateTimeInterface $start,
    \DateTimeInterface $end
    ): array {
        return $this->createQueryBuilder('s')
            ->andWhere('s.agent = :agent')
            ->andWhere('s.startAt < :end')
            ->andWhere('s.endAt > :start')
            ->setParameter('agent', $agent)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('s.startAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return PlanningShift[]
     */
    public function findForAgentInRange(User $agent, \DateTimeInterface $from, \DateTimeInterface $to): array
    {
        return $this->findFiltered($agent, $from, $to, null, null, null);
    }
}
