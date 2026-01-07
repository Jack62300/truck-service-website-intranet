<?php

namespace App\Command;

use App\Entity\Tasks;
use App\Repository\TasksRepository;
use App\Service\TaskNotifier;
use App\Service\TaskScheduler;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:tasks:watch',
    description: 'Envoie les notifications et marque les tâches NON FAIT si dépassées.'
)]
class TaskWatchCommand extends Command
{
    public function __construct(
        private TasksRepository $taskRepo,
        private TaskScheduler $scheduler,
        private TaskNotifier $notifier,
        private EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // ⚠️ COMMANDE DÉSACTIVÉE
        // Les tâches doivent être exécutées MANUELLEMENT par les agents
        // Pas de vérification automatique ni de marquage automatique NON FAIT

        $output->writeln('<comment>TaskWatchCommand est désactivé - Les tâches sont gérées manuellement</comment>');
        return Command::SUCCESS;

        /* ANCIEN CODE - DÉSACTIVÉ
        $now = new \DateTimeImmutable();
        $tasks = $this->taskRepo->findPendingNotStarted();

        foreach ($tasks as $task) {
            \assert($task instanceof Task);

            $effective = $this->scheduler->effectiveScheduledAt($task);
            $diffSeconds = $effective->getTimestamp() - $now->getTimestamp();
            $diffMinutes = (int) floor($diffSeconds / 60);

            // Notifications (dans l'heure avant)
            if ($diffMinutes <= 60 && $diffMinutes > 30 && !$task->isNotif60Sent()) {
                $this->notifier->sendReminder($task, 60);
                $task->setNotif60Sent(true);
            }
            if ($diffMinutes <= 30 && $diffMinutes > 5 && !$task->isNotif30Sent()) {
                $this->notifier->sendReminder($task, 30);
                $task->setNotif30Sent(true);
            }
            if ($diffMinutes <= 5 && $diffMinutes >= 0 && !$task->isNotif5Sent()) {
                $this->notifier->sendReminder($task, 5);
                $task->setNotif5Sent(true);
            }

            // Dépassement => NON FAIT + lock
            if ($this->scheduler->markNonFaitIfOverdue($task, $now)) {
                // Optionnel: email "non fait"
            }
        }

        $this->em->flush();
        return Command::SUCCESS;
        */
    }
}
