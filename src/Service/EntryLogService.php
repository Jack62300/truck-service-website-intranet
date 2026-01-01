<?php

namespace App\Service;

use App\Entity\EntryLog;
use Doctrine\ORM\EntityManagerInterface;

class EntryLogService
{
    public function __construct(private EntityManagerInterface $em) {}

    public function markAsExit(EntryLog $entry, bool $badgeRestitue = null): void
    {
        $entry->setPresent(false);
        $entry->setDateSortie(new \DateTimeImmutable());
        $entry->setBadgeRestitue($badgeRestitue);

        $this->em->flush();
    }
}
