<?php

namespace App\Repository;

use App\Entity\SharedFile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SharedFileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SharedFile::class);
    }

    public function findByToken(string $token): ?SharedFile
    {
        return $this->findOneBy(['shareToken' => $token]);
    }
}
