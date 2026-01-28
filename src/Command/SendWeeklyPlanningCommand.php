<?php

namespace App\Command;

use App\Repository\PlanningShiftRepository;
use App\Repository\UserRepository;
use App\Service\PlanningMailerService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'planning:send:weekly',
    description: 'Envoie le planning individuel PDF de la semaine en cours à chaque agent.'
)]
class SendWeeklyPlanningCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private UserRepository $userRepo,
        private PlanningShiftRepository $shiftRepo,
        private PlanningMailerService $mailer
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $today = new \DateTimeImmutable('today');
        $from = $today->modify('monday this week')->setTime(0,0);
        $to = $today->modify('sunday this week')->setTime(23,59,59);

        $users = $this->userRepo->findAll();

        $sent = 0;

        foreach ($users as $user) {
            if (!method_exists($user, 'getEmail') || !$user->getEmail()) {
                continue;
            }

            // Evite d'envoyer aux users sans shifts dans la période
            $shifts = $this->shiftRepo->findForAgentInRange($user, $from, $to);
            if (count($shifts) === 0) {
                continue;
            }

            $this->mailer->sendAgentPlanningPdf($user, $from, $to);
            $sent++;
        }

        $output->writeln(sprintf('OK: %d email(s) envoyés.', $sent));
        $this->release();
        return Command::SUCCESS;
    }
}
