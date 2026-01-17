<?php

namespace App\Service;

use App\Entity\Tasks;
use App\Entity\TaskBoard;
use App\Repository\TasksRepository;
use App\Repository\TaskBoardRepository;
use App\Repository\TaskTemplateRepository;
use Doctrine\ORM\EntityManagerInterface;

class TaskBoardManager
{
    public function __construct(
        private TasksRepository $tasksRepo,
        private TaskBoardRepository $boardRepo,
        private TaskTemplateRepository $templateRepo,
        private EntityManagerInterface $em,
        private WorkShiftSettings $settings,
        private AlertNotificationService $alertService,
    ) {}

    /**
     * Assure qu’un tableau courant existe (appelé à chaque affichage).
     */
    public function ensureCurrentFromTemplates(string $shift, \DateTimeImmutable $now): void
    {
        $runDate = $this->resolveRunDate($now, $shift);

        if ($this->tasksRepo->countCurrentForShift($shift, $runDate) > 0) {
            return;
        }

        $this->generateCurrentFromTemplates($shift, $runDate);
    }

    /**
     * 🔴 RESET / GÉNÉRATION PROPRE
     * 👉 La date est TOUJOURS la date du jour (runDate)
     * 👉 Le template fournit UNIQUEMENT l’heure
     */
    public function generateCurrentFromTemplates(string $shift, \DateTimeImmutable $runDate): void
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());

        // Optionnel mais robuste : s’assurer que $runDate est dans le bon TZ
        $runDate = $runDate->setTimezone($tz)->setTime(0, 0, 0);

        $templates = $this->templateRepo->findBy(
            ['shift' => $shift],
            ['plannedTime' => 'ASC']
        );

        foreach ($templates as $template) {
            // ✅ On prend la date DU JOUR + heure du template
            $plannedTime = $template->getPlannedTime();

            $scheduledAt = $runDate->setTime(
                (int) $plannedTime->format('H'),
                (int) $plannedTime->format('i'),
                0
            );

            $task = new Tasks();
            $task->setTitle($template->getTitle());
            $task->setShift($shift);
            $task->setTemplate($template);
            $task->setRunDate($runDate);
            $task->setScheduledAt($scheduledAt);
            $task->setTechnicalSummary(Tasks::TECH_A_FAIRE);
            $task->setLocked(false);

            // agents vides au reset
            $task->setAgent1('');
            $task->setAgent2(null);
            $task->setAgent3(null);

            if ($template->hasPointage()) {
                $task->setPointageStatus(Tasks::POINTAGE_NONE);
            }

            $this->em->persist($task);
        }

        $this->em->flush();
    }

    /**
     * Archive le tableau courant (PDF, historique, etc).
     * Génère aussi des alertes pour les tâches NON FAITES
     */
    public function archiveCurrentBoard(string $shift, \DateTimeImmutable $now): ?TaskBoard
    {
        $runDate = $this->resolveRunDate($now, $shift);
        $tasks   = $this->tasksRepo->findForUsersRunDate($shift, $runDate);

        if (!$tasks) {
            return null;
        }

        $tz = new \DateTimeZone($this->settings->getTimezone());

        $board = $this->boardRepo->getOrCreateCurrentBoard($runDate, $shift);
        $board->setSavedAt(new \DateTimeImmutable('now', $tz));

        // Générer des alertes pour les tâches NON FAITES
        foreach ($tasks as $task) {
            $task->setBoard($board);
            $board->getTasks()->add($task);

            // Si la tâche est NON FAITE, créer une alerte
            if ($task->getTechnicalSummary() === Tasks::TECH_NON_FAIT) {
                $this->alertService->createTaskNotDoneAlert(
                    $task->getTitle(),
                    $task->getShift(),
                    $task->getScheduledAt(),
                    $task->getAgent1() ?: 'Non assigné',
                    $task->getId()
                );
            }
        }

        $this->em->flush();
        return $board;
    }

    /**
     * Reset manuel depuis l’admin
     */
    public function resetShift(string $shift, \DateTimeImmutable $now): ?TaskBoard
    {
        $runDate = $this->resolveRunDate($now, $shift);

        foreach ($this->tasksRepo->findForUsersRunDate($shift, $runDate) as $task) {
            $this->em->remove($task);
        }

        $this->em->flush();

        $this->generateCurrentFromTemplates($shift, $runDate);

        return null;
    }

    /**
     * 🔑 Résolution de la date métier
     *
     * Règle métier demandée :
     * - reset / sauvegarde toujours sur la date du jour (J)
     * - le shift ne doit jamais ramener à J-1
     */
    private function resolveRunDate(\DateTimeImmutable $now, string $shift): \DateTimeImmutable
    {
        $tz = new \DateTimeZone($this->settings->getTimezone());
        $local = $now->setTimezone($tz);

        // IMPORTANT : ne JAMAIS soustraire 1 jour ici
        return $local->setTime(0, 0, 0);
    }
}
