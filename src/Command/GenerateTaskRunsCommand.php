<?php

namespace App\Command;

use App\Entity\TaskRun;
use App\Entity\TaskTemplate;
use App\Repository\TaskRunRepository;
use App\Repository\TaskTemplateRepository;
use App\Service\BusinessDateResolver;
use App\Service\WorkShiftSettings;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:generate-task-runs',
    description: 'Génère les TaskRun du jour (business day) pour un shift (DAY/NIGHT).'
)]
class GenerateTaskRunsCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private EntityManagerInterface $em,
        private TaskTemplateRepository $templateRepo,
        private TaskRunRepository $runRepo,
        private BusinessDateResolver $businessResolver,
        private WorkShiftSettings $settings
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('shift', InputArgument::REQUIRED, 'DAY ou NIGHT');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $shift = strtoupper((string) $input->getArgument('shift'));
        if (!in_array($shift, [TaskTemplate::SHIFT_DAY, TaskTemplate::SHIFT_NIGHT], true)) {
            $output->writeln('<error>Shift invalide. Utilise DAY ou NIGHT.</error>');
            return Command::FAILURE;
        }

        $now = new \DateTimeImmutable('now', new \DateTimeZone($this->settings->getTimezone()));
        $businessDate = $this->businessResolver->resolve($now);

        if ($this->runRepo->existsForDayAndShift($businessDate, $shift)) {
            $output->writeln('<comment>Déjà généré pour ce jour/shift. Rien à faire.</comment>');
            return Command::SUCCESS;
        }

        $templates = $this->templateRepo->findActiveByShift($shift);

        $tz = new \DateTimeZone($this->settings->getTimezone());

        foreach ($templates as $tpl) {
            $planned = $tpl->getPlannedTime()->setTimezone($tz);

            $scheduledAt = $businessDate
                ->setTimezone($tz)
                ->setTime((int)$planned->format('H'), (int)$planned->format('i'), 0);

            $run = new TaskRun();
            $run->setTemplate($tpl);
            $run->setBusinessDate($businessDate);
            $run->setShift($tpl->getShift());
            $run->setScheduledAt($scheduledAt);
            $run->setTechnicalSummary(TaskRun::TECH_A_FAIRE);
            $run->setLocked(false);
            $run->setNotes($tpl->getNotes());

            $this->em->persist($run);
        }

        $this->em->flush();

        $output->writeln('<info>TaskRun générés pour ' . $businessDate->format('Y-m-d') . ' shift=' . $shift . '</info>');
        $this->release();
        return Command::SUCCESS;
    }
}
