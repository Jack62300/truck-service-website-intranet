<?php

namespace App\Service;

use App\Entity\Tasks;
use App\Repository\TasksRepository;
use App\Repository\TaskTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;

class DailyTaskGenerator
{
    public function __construct(
        private TaskTemplateRepository $templateRepo,
        private TasksRepository $tasksRepo,
        private EntityManagerInterface $em,
        private WorkShiftSettings $settings
    ) {}

    /**
     * 👉 La runDate est TOUJOURS la date civile du jour
     * Le cutover sert UNIQUEMENT à savoir quand régénérer, pas à changer la date.
     */
    public function resolveRunDate(\DateTimeImmutable $now): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());

        return $now
            ->setTimezone($tz)
            ->setTime(0, 0, 0);
    }

    /**
     * Génère les tâches du jour depuis les templates si absentes
     */
    public function ensureGenerated(\DateTimeImmutable $now, string $shift): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $runDate = $this->resolveRunDate($now, $shift);

        // 🚫 INTERDIT AVANT L’HEURE DE BASCULE
        if (!$this->canGenerate($now, $shift)) {
            return $runDate;
        }

        // ✅ Déjà généré → rien à faire
        if ($this->tasksRepo->countForRunDate($shift, $runDate) > 0) {
            return $runDate;
        }

        $templates = $this->templateRepo->findActiveByShift($shift);

        foreach ($templates as $tpl) {
            $time = $tpl->getPlannedTime(); // time-only (HH:MM)

            $scheduledAt = $runDate->setTime(
                (int) $time->format('H'),
                (int) $time->format('i'),
                0
            );

            $task = new Tasks();
            $task->setTitle($tpl->getTitle());
            $task->setShift($shift);
            $task->setScheduledAt($scheduledAt);
            $task->setRunDate($runDate);
            $task->setTemplate($tpl);
            

            // Defaults métier
            $task->setTechnicalSummary(Tasks::TECH_A_FAIRE);
            $task->setLocked(false);
            $task->setAgent1('');
            $task->setNotes($tpl->getNotes());

            $this->em->persist($task);
        }

        $this->em->flush();

        return $runDate;
    }

    private function canGenerate(\DateTimeImmutable $now, string $shift): bool
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $now->setTimezone($tz);

        return match ($shift) {
            Tasks::SHIFT_DAY   => $local >= $local->setTime(5, 0, 0),
            Tasks::SHIFT_NIGHT => $local >= $local->setTime(17, 0, 0),
            default => false,
        };
    }
}
