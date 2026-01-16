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

    /**
     * Récupère le log actif non clôturé de l'utilisateur (tous postes confondus)
     */
    public function getActiveMainLog(User $user): ?MainLog
    {
        $openLogs = $this->repo->findAllOpen();

        foreach ($openLogs as $log) {
            // On retourne le premier log ouvert (il ne devrait y en avoir qu'un)
            if (!$log->isClosed()) {
                return $log;
            }
        }

        return null;
    }

    /**
     * Crée un nouveau log pour un poste spécifique choisi par l'utilisateur
     */
    public function createMainLogForShift(User $user, string $shiftType): MainLog
    {
        $now = new \DateTimeImmutable();

        // Ferme tous les logs ouverts existants
        $openLogs = $this->repo->findAllOpen();
        foreach ($openLogs as $log) {
            if (!$log->isClosed()) {
                $log->close($user);
            }
        }
        $this->em->flush();

        // Résout la fenêtre pour le poste choisi
        $window = $this->shiftResolver->resolveWindowForShift($shiftType, $now);

        $shiftName    = (string) ($window['name'] ?? '');
        $shiftStartAt = $this->normalizeToMinute($window['shiftStartAt'] ?? null);
        $shiftEndAt   = $this->normalizeToMinute($window['shiftEndAt'] ?? null);

        if (!$shiftName || !$shiftStartAt || !$shiftEndAt) {
            throw new \RuntimeException('ShiftResolver::resolveWindowForShift() doit retourner name, shiftStartAt, shiftEndAt.');
        }

        // Crée le nouveau log
        $log = new MainLog();
        $log->setShiftName($shiftName);
        $log->setShiftStartAt($shiftStartAt);
        $log->setShiftEndAt($shiftEndAt);
        $log->setCreatedBy($user);

        $this->em->persist($log);
        $this->em->flush();

        return $log;
    }

    public function getOrCreateCurrentMainLog(User $user): MainLog
    {
        $now = new \DateTimeImmutable();

        $window = $this->shiftResolver->resolveWindow($now);

        $shiftName    = (string) ($window['name'] ?? '');
        $shiftStartAt = $this->normalizeToMinute($window['shiftStartAt'] ?? null);
        $shiftEndAt   = $this->normalizeToMinute($window['shiftEndAt'] ?? null);

        if (!$shiftName || !$shiftStartAt || !$shiftEndAt) {
            throw new \RuntimeException('ShiftResolver::resolveWindow() doit retourner name, shiftStartAt, shiftEndAt.');
        }

        $currentWindowKey = $this->windowKey($shiftName, $shiftStartAt, $shiftEndAt);

        /**
         * 1) Clôturer seulement ce qui doit l’être :
         *    - logs ouverts DÉPASSÉS (now >= shiftEndAt du log)
         *    - logs ouverts qui ne correspondent pas à la fenêtre actuelle,
         *      MAIS uniquement si on est effectivement passé au poste suivant (donc dépassé leur fin)
         *
         * Important :
         * - Ne pas clôturer “tout le temps” à cause de comparaisons DateTime trop strictes.
         * - Toujours FLUSH si on a clôturé quelque chose, même si on retourne un log existant.
         */
        $openLogs = $this->repo->findAllOpen();
        $closedAny = false;

        foreach ($openLogs as $open) {
            if ($open->isClosed()) {
                continue;
            }

            $openShiftName = (string) $open->getShiftName();
            $openStartAt   = $this->normalizeToMinute($open->getShiftStartAt());
            $openEndAt     = $this->normalizeToMinute($open->getShiftEndAt());

            // Si on ne peut pas déterminer correctement la fenêtre du log existant, on ne touche pas
            if (!$openShiftName || !$openStartAt || !$openEndAt) {
                continue;
            }

            $openKey = $this->windowKey($openShiftName, $openStartAt, $openEndAt);

            // Si c’est bien le log de la fenêtre actuelle, on le garde ouvert
            if ($openKey === $currentWindowKey) {
                continue;
            }

            /**
             * Clôture “safe” :
             * On ne clôture un log d’une autre fenêtre que s’il est réellement dépassé.
             * Cela évite le cas où resolveWindow() renvoie des DateTime “différents” (secondes/timezone)
             * et déclenche des clôtures en boucle.
             */
            if ($now >= $openEndAt) {
                $open->close($user);
                $closedAny = true;
            }
        }

        if ($closedAny) {
            $this->em->flush(); // ✅ Fix principal : persiste les clôtures, même si on retourne un log existant
        }

        /**
         * 2) Chercher main courante ouverte correspondant EXACTEMENT à la fenêtre actuelle
         *    (on passe des DateTime normalisés à la minute pour éviter les mismatches)
         */
        $current = $this->repo->findOpenForShift($shiftStartAt, $shiftEndAt, $shiftName);
        if ($current) {
            return $current;
        }

        /**
         * 3) Créer nouvelle main courante du poste courant
         */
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

        $logStart = $this->normalizeToMinute($log->getShiftStartAt());
        $logEnd   = $this->normalizeToMinute($log->getShiftEndAt());

        /**
         * Si log fourni est clôturé OU hors fenêtre => on bascule automatiquement sur le poste courant.
         *
         * Correction : ne pas re-clôturer en boucle.
         * On clôture uniquement si :
         * - le log n’est pas déjà clôturé
         * - et il est réellement dépassé (now >= shiftEndAt)
         */
        if (
            $log->isClosed()
            || ($logStart && $now < $logStart)
            || ($logEnd && $now >= $logEnd)
        ) {
            // clôture si nécessaire (log dépassé)
            if (!$log->isClosed() && $logEnd && $now >= $logEnd) {
                $log->close($author);
                $this->em->flush(); // ✅ persiste la clôture immédiatement
            }

            // bascule sur le log du poste courant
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
        if ($log->isClosed()) {
            return;
        }

        $log->close($by);
        $this->em->flush();
    }

    /**
     * Normalise une date à la minute (secondes = 0) et retourne DateTimeImmutable.
     * Accepte DateTimeInterface|null.
     */
    private function normalizeToMinute($dt): ?\DateTimeImmutable
    {
        if ($dt === null) {
            return null;
        }

        if ($dt instanceof \DateTimeImmutable) {
            $immutable = $dt;
        } elseif ($dt instanceof \DateTimeInterface) {
            $immutable = \DateTimeImmutable::createFromInterface($dt);
        } else {
            throw new \InvalidArgumentException('Date attendue (DateTimeInterface) ou null.');
        }

        return $immutable->setTime(
            (int) $immutable->format('H'),
            (int) $immutable->format('i'),
            0
        );
    }

    /**
     * Clé stable pour comparer les fenêtres sans tomber dans les pièges d’objets DateTime recréés.
     */
    private function windowKey(string $name, \DateTimeImmutable $start, \DateTimeImmutable $end): string
    {
        return $name.'|'.$start->format('Y-m-d H:i').'|'.$end->format('Y-m-d H:i');
    }
}
