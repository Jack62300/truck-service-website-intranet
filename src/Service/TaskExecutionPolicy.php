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
        $nowLocal = $now->setTimezone($tz)->setTime((int)$now->format('H'), (int)$now->format('i'), 0);

        // --- Récupération de l’heure prévue (effective) ---
        if ($subject instanceof Tasks) {
            $effective = $this->scheduler->effectiveScheduledAt($subject);
        } else {
            // TaskRun porte déjà scheduledAt (si c’est ton modèle)
            $effective = $subject->getScheduledAt();
        }

        $scheduled = $effective->setTimezone($tz)->setTime(
            (int)$effective->format('H'),
            (int)$effective->format('i'),
            0
        );

        $earlyLimit = $scheduled->sub(new \DateInterval('PT' . $this->settings->getEarlyStartMinutes() . 'M'));
        $lateLimit  = $scheduled->add(new \DateInterval('PT' . $this->settings->getLateStartMinutes() . 'M'));

        if ($nowLocal < $earlyLimit) {
            return self::TOO_EARLY;
        }

        if ($nowLocal > $lateLimit) {
            return self::TOO_LATE;
        }

        // ✅ Dans la fenêtre mais pas à l’heure exacte => raison obligatoire (y compris 1h avant)
        if ($nowLocal->getTimestamp() !== $scheduled->getTimestamp()) {
            return self::OK_REASON_REQUIRED;
        }

        return self::OK;
    }
}
