<?php

namespace App\Service;

use App\Entity\TaskBoard;
use App\Entity\Tasks;
use App\Repository\TaskBoardRepository;
use App\Repository\TasksRepository;
use App\Repository\TaskTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;

class TaskBoardManager
{
    public function __construct(
        private TaskTemplateRepository $templateRepo,
        private TasksRepository $tasksRepo,
        private TaskBoardRepository $boardRepo,
        private EntityManagerInterface $em,
        private WorkShiftSettings $settings,
    ) {}

    /**
     * Génère le tableau courant depuis les templates
     * 👉 TOUJOURS basé sur la date métier calculée depuis $now
     */
    public function generateCurrentFromTemplates(string $shift, \DateTimeImmutable $now): void
    {
        $runDate = $this->resolveRunDate($now, $shift);

        $templates = $this->templateRepo->findActiveByShift($shift);
        if (!$templates) {
            return;
        }

        $tz = new \DateTimeZone($this->settings->getTimezone());

        foreach ($templates as $tpl) {
            $plannedTime = $tpl->getPlannedTime(); // heure uniquement

            // ✅ Date = date du clic (runDate), heure = template
            $scheduledAt = $runDate
                ->setTimezone($tz)
                ->setTime(
                    (int) $plannedTime->format('H'),
                    (int) $plannedTime->format('i'),
                    0
                );

            $task = new Tasks();
            $task->setTitle($tpl->getTitle());
            $task->setShift($shift);
            $task->setRunDate($runDate);
            $task->setScheduledAt($scheduledAt);
            $task->setTemplate($tpl);

            // valeurs métier par défaut
            $task->setTechnicalSummary(Tasks::TECH_A_FAIRE);
            $task->setPointageStatus(Tasks::POINTAGE_NONE);
            $task->setLocked(false);
            $task->setAgent1('');
            $task->setNotes($tpl->getNotes());

            $this->em->persist($task);
        }

        $this->em->flush();
    }

    /**
     * Reset complet du tableau pour un shift :
     * - archive le board courant
     * - supprime les tasks courantes
     * - recrée depuis templates AVEC LA DATE DU CLIC
     */
    public function resetShift(string $shift, \DateTimeImmutable $now): ?TaskBoard
    {
        $runDate = $this->resolveRunDate($now, $shift);

        // Archivage
        $board = $this->archiveCurrentBoard($shift, $now);

        // Suppression des tâches courantes
        foreach ($this->tasksRepo->findForUsersRunDate($shift, $runDate) as $task) {
            $this->em->remove($task);
        }

        $this->em->flush();

        // 🔥 Recréation AVEC LA DATE DU CLIC
        $this->generateCurrentFromTemplates($shift, $now);

        return $board;
    }

    /**
     * Archive le tableau courant
     */
    public function archiveCurrentBoard(string $shift, \DateTimeImmutable $now): ?TaskBoard
    {
        $runDate = $this->resolveRunDate($now, $shift);
        $tasks = $this->tasksRepo->findForUsersRunDate($shift, $runDate);

        if (!$tasks) {
            return null;
        }

        $tz = new \DateTimeZone($this->settings->getTimezone());

        $board = $this->boardRepo->getOrCreateCurrentBoard($runDate, $shift);
        $board->setSavedAt(new \DateTimeImmutable('now', $tz));
        $board->setLocked(true);

        foreach ($tasks as $task) {
            $task->setBoard($board);
            $task->setLocked(true);
        }

        $this->em->flush();

        return $board;
    }

    /**
     * Date métier en fonction du shift (logique existante conservée)
     */
    private function resolveRunDate(\DateTimeImmutable $now, string $shift): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $now->setTimezone($tz);

        $cutover = match ($shift) {
            Tasks::SHIFT_DAY   => $local->setTime(5, 0, 0),
            Tasks::SHIFT_NIGHT => $local->setTime(17, 0, 0),
            default            => $local->setTime(0, 0, 0),
        };

        if ($local < $cutover) {
            $local = $local->sub(new \DateInterval('P1D'));
        }

        return $local->setTime(0, 0, 0);
    }

    public function ensureCurrentFromTemplates(string $shift, \DateTimeImmutable $now): void
    {
        $runDate = $this->resolveRunDate($now, $shift);

        // ✅ Si des tâches existent déjà pour ce shift/date → on ne recrée pas
        if ($this->tasksRepo->countCurrentForShift($shift, $runDate) > 0) {
            return;
        }

        // Sinon génération normale
        $this->generateCurrentFromTemplates($shift, $now);
    }
}
