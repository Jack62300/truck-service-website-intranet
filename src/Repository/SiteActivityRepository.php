<?php

namespace App\Repository;

use App\Entity\SiteActivity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\EntityManagerInterface;

class SiteActivityRepository extends ServiceEntityRepository
{
    private EntityManagerInterface $em;

    public function __construct(
        ManagerRegistry $registry,
        EntityManagerInterface $em
    ) {
        parent::__construct($registry, SiteActivity::class);
        $this->em = $em;
    }

    public function getOrCreate(): SiteActivity
    {
        $activity = $this->findOneBy([]);

        if (!$activity) {
            $activity = new SiteActivity();
            $activity->setLastActivityAt(new \DateTime());

            $this->em->persist($activity);
            $this->em->flush();
        }

        return $activity;
    }
}
