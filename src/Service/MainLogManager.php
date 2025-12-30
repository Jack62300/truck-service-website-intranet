<?php

namespace App\Service;

use App\Entity\MainLog;
use App\Entity\MainLogEntry;
use App\Entity\User;
use App\Repository\MainLogRepository;
use Doctrine\ORM\EntityManagerInterface;

class MainLogManager
{
    public function __construct(
        private readonly ShiftResolver $shiftResolver,
        private readonly MainLogRepository $mainLogRepository,
        private readonly EntityManagerInterface $em,
    ) {}

    public function getOrCreateCurrentMainLog(User $user, \DateTimeImmutable $now = new \DateTimeImmutable()): MainLog
    {
        $shift = $this->shiftResolver->resolve($now);

        $existing = $this->mainLogRepository->findOpenForShift(
            $shift['shiftStart'],
            $shift['shiftEnd'],
            $shift['shiftName']
        );

        if ($existing) {
            return $existing;
        }

        $mainLog = new MainLog();
        $mainLog->setShiftName($shift['shiftName']);
        $mainLog->setShiftStartAt($shift['shiftStart']);
        $mainLog->setShiftEndAt($shift['shiftEnd']);
        $mainLog->setCreatedBy($user);

        $this->em->persist($mainLog);
        $this->em->flush();

        return $mainLog;
    }

    public function addEntry(MainLog $mainLog, User $author, string $description, bool $isAutomatic = false, ?\App\Entity\IncidentReport $source = null): MainLogEntry
    {
        if ($mainLog->isClosed()) {
            throw new \RuntimeException('Main courante clôturée : ajout impossible.');
        }

        $entry = new MainLogEntry();
        $entry->setAuthor($author);
        $entry->setDescription($description);
        $entry->setIsAutomatic($isAutomatic);
        $entry->setSourceReport($source);

        $mainLog->addEntry($entry);

        $this->em->persist($entry);
        $this->em->flush();

        return $entry;
    }

    public function close(MainLog $mainLog, User $closer): void
    {
        if ($mainLog->isClosed()) {
            return;
        }

        $mainLog->setIsClosed(true);
        $mainLog->setClosedAt(new \DateTimeImmutable());
        $mainLog->setClosedBy($closer);

        $this->em->flush();
    }
}
