<?php

namespace App\Service;

use App\Entity\Tasks;
use App\Entity\TaskRun;

class TaskExecutionPolicy
{
    public const OK = 'OK';
    public const OK_REASON_REQUIRED = 'OK_REASON_REQUIRED';
    public const TOO_EARLY = 'TOO_EARLY';
    public const TOO_LATE = 'TOO_LATE';

    public function __construct(
        private WorkShiftSettings $settings,
        private TaskScheduler $scheduler, // ✅ si tu utilises effectiveScheduledAt()
    ) {}

    /**
     * ✅ Accepte Tasks OU TaskRun pour éviter l’erreur:
     * "Argument #1 must be TaskRun, Tasks given"
     */
    public function decide(Tasks|TaskRun $subject, \DateTimeImmutable $now): string
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());

        // Maintenant on travaille proprement en timezone settings
        $nowLocal = $now->setTimezone($tz);
        $nowLocal = $nowLocal->setTime(
            (int) $nowLocal->format('H'),
            (int) $nowLocal->format('i'),
            0
        );

        // --- Récupération de l’heure prévue (effective) ---
        if ($subject instanceof Tasks) {
            $effective = $this->scheduler->effectiveScheduledAt($subject);
        } else {
            // TaskRun porte déjà scheduledAt (si c’est ton modèle)
            $effective = $subject->getScheduledAt();
        }

        $effectiveLocal = $effective->setTimezone($tz)->setTime(
            (int) $effective->format('H'),
            (int) $effective->format('i'),
            0
        );

        $earlyMinutes = (int) $this->settings->getEarlyStartMinutes();
        $lateMinutes  = (int) $this->settings->getLateStartMinutes();

        $earlyLimit = $effectiveLocal->sub(new \DateInterval('PT' . $earlyMinutes . 'M'));
        $lateLimit  = $effectiveLocal->add(new \DateInterval('PT' . $lateMinutes . 'M'));

        if ($nowLocal < $earlyLimit) {
            return self::TOO_EARLY;
        }

        if ($nowLocal > $lateLimit) {
            return self::TOO_LATE;
        }

        // ✅ Dans la fenêtre mais pas à l’heure exacte => raison obligatoire
        if ($nowLocal->getTimestamp() !== $effectiveLocal->getTimestamp()) {
            return self::OK_REASON_REQUIRED;
        }

        return self::OK;
    }
}
