<?php

namespace App\Service;

use App\Entity\IncidentReport;
use App\Entity\MainLog;
use App\Entity\MainLogEntry;
use App\Entity\User;
use App\Repository\MainLogRepository;
use Doctrine\ORM\EntityManagerInterface;

class MainLogManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ShiftResolver $shiftResolver,
        private readonly MainLogRepository $repo
    ) {}

    public function getOrCreateCurrentMainLog(User $user): MainLog
    {
        $now = new \DateTimeImmutable();
        $window = $this->shiftResolver->resolveWindow($now);

        $shiftName = $window['name'];
        $shiftStartAt = $window['shiftStartAt'];
        $shiftEndAt = $window['shiftEndAt'];

        // 1) Clôturer toute main courante encore ouverte qui ne correspond pas à la fenêtre actuelle
        // (couvre les cas: changement de poste, oubli de clôture, passage au lendemain, etc.)
        $openLogs = $this->repo->findAllOpen();
        foreach ($openLogs as $open) {
            if (
                $open->getShiftStartAt() != $shiftStartAt ||
                $open->getShiftEndAt() != $shiftEndAt ||
                $open->getShiftName() !== $shiftName
            ) {
                $open->close($user);
            }
        }

        // 2) Chercher main courante ouverte correspondant EXACTEMENT à la fenêtre actuelle
        $current = $this->repo->findOpenForShift($shiftStartAt, $shiftEndAt, $shiftName);
        if ($current) {
            return $current;
        }

        // 3) Créer nouvelle main courante du poste courant
        $log = new MainLog();
        $log->setShiftName($shiftName);
        $log->setShiftStartAt($shiftStartAt);
        $log->setShiftEndAt($shiftEndAt);
        $log->setCreatedBy($user);

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }

    public function addEntry(
        MainLog $log,
        User $author,
        string $description,
        bool $isAutomatic = false,
        ?IncidentReport $sourceReport = null
    ): MainLogEntry {
        $now = new \DateTimeImmutable();

        // Si log fourni est clôturé OU hors fenêtre => on bascule automatiquement sur le poste courant
        if ($log->isClosed() || $now < $log->getShiftStartAt() || $now >= $log->getShiftEndAt()) {
            // clôture si nécessaire
            if (!$log->isClosed() && $now >= $log->getShiftEndAt()) {
                $log->close($author);
                $this->em->flush();
            }
            $log = $this->getOrCreateCurrentMainLog($author);
        }

        $entry = new MainLogEntry();
        $entry->setMainLog($log);
        $entry->setAuthor($author);
        $entry->setDescription($description);
        $entry->setIsAutomatic($isAutomatic);
        $entry->setSourceReport($sourceReport);
        $entry->setCreatedAt($now);

        $this->em->persist($entry);
        $this->em->flush();

        return $entry;
    }

    public function close(MainLog $log, User $by): void
    {
        $log->close($by);
        $this->em->flush();
    }
}
