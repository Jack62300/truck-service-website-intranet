<?php

namespace App\Command;

use App\Repository\SiteActivityRepository;
use App\Service\AlertNotifierInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:check-inactivity',
    description: 'Vérifie l\'inactivité du site et déclenche une alerte'
)]
class CheckInactivityCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private SiteActivityRepository $repository,
        private AlertNotifierInterface $notifier,
        private int $inactivityMinutes
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }
        $activity = $this->repository->getOrCreate();
        $last = $activity->getLastActivityAt();

        $threshold = (new \DateTime())->modify("-{$this->inactivityMinutes} minutes");

        if ($last < $threshold) {
            $this->notifier->notify(
                sprintf(
                    'Aucune activité détectée depuis %s',
                    $last->format('d/m/Y H:i')
                )
            );
        }

        $this->release();
        return Command::SUCCESS;
    }
}
