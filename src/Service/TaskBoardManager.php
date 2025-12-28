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

    public function ensureCurrentFromTemplates(string $shift, \DateTimeImmutable $now): void
    {
        $runDate = $this->resolveRunDate($now, $shift);

        if ($this->tasksRepo->countCurrentForShift($shift, $runDate) > 0) {
            return;
        }

        if (!$this->templateRepo->findActiveByShift($shift)) {
            return;
        }

        $this->generateCurrentFromTemplates($shift, $runDate);
    }

    public function generateCurrentFromTemplates(string $shift, \DateTimeImmutable $runDate): void
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $runDate = $runDate->setTimezone($tz);

        foreach ($this->templateRepo->findActiveByShift($shift) as $tpl) {
            $time = $tpl->getPlannedTime();

            $task = new Tasks();
            $task->setTitle($tpl->getTitle());
            $task->setShift($shift);
            $task->setRunDate($runDate);
            $task->setScheduledAt(
                $runDate->setTime(
                    (int) $time->format('H'),
                    (int) $time->format('i'),
                    0
                )
            );
            $task->setTemplate($tpl);
            $task->setTechnicalSummary(Tasks::TECH_A_FAIRE);
            $task->setLocked(false);
            $task->setAgent1('');
            $task->setNotes($tpl->getNotes());
            $task->setPointageStatus(Tasks::POINTAGE_NONE);

            $this->em->persist($task);
        }

        $this->em->flush();
    }

    /**
     * ✅ VERSION CORRECTE : rattachement TOUJOURS effectué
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

        // ⚠️ ON NE SORT PLUS ICI
        if (!$board->isLocked()) {
            $board->setSavedAt(new \DateTimeImmutable('now', $tz));
            $board->setLocked(true);
        }

        // ✅ RATTACHEMENT TOUJOURS FAIT
        foreach ($tasks as $task) {
            $task->setBoard($board);
            $task->setLocked(true);

            if (!$board->getTasks()->contains($task)) {
                $board->getTasks()->add($task);
            }
        }

        $this->em->flush();

        return $board;
    }

    public function resetShift(string $shift, \DateTimeImmutable $now): ?TaskBoard
    {
        $runDate = $this->resolveRunDate($now, $shift);

        $board = $this->archiveCurrentBoard($shift, $now);

        foreach ($this->tasksRepo->findForUsersRunDate($shift, $runDate) as $task) {
            $this->em->remove($task);
        }

        $this->em->flush();

        $this->generateCurrentFromTemplates($shift, $runDate);

        return $board;
    }

    private function resolveRunDate(\DateTimeImmutable $now, string $shift): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $now->setTimezone($tz);

        $cutover = match ($shift) {
            Tasks::SHIFT_DAY => $local->setTime(5, 0),
            Tasks::SHIFT_NIGHT => $local->setTime(17, 0),
            default => $local->setTime(0, 0),
        };

        if ($local < $cutover) {
            $local = $local->sub(new \DateInterval('P1D'));
        }

        return $local->setTime(0, 0);
    }
}
