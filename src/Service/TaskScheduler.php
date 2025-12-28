<?php

namespace App\Service;

use App\Entity\Tasks;
use App\Repository\ShiftOverrideRepository;

class TaskScheduler
{
    public function __construct(
        private ShiftOverrideRepository $overrideRepo
    ) {}

    /**
     * Heure effective de la tâche (avec override éventuel)
     */
    public function effectiveScheduledAt(Tasks $task): \DateTimeImmutable
    {
        $baseDate = $task->getScheduledAt()->setTime(0, 0);

        $override = $this->overrideRepo->findOneFor(
            $baseDate,
            $task->getShift()
        );

        if (!$override || $override->getDelayHours() === 0) {
            return $task->getScheduledAt();
        }

        return $task->getScheduledAt()->add(
            new \DateInterval('PT' . $override->getDelayHours() . 'H')
        );
    }
}
