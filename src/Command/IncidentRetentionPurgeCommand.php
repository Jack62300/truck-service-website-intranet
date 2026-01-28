<?php

namespace App\Command;

use App\Service\IncidentRetentionManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:incident:retention:purge',
    description: 'Suppression définitive des rapports arrivés à échéance RGPD.'
)]
class IncidentRetentionPurgeCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private readonly IncidentRetentionManager $manager,
        private readonly int $retentionYears,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('years', null, InputOption::VALUE_OPTIONAL, 'Override durée (années).')
            ->addOption('batch', null, InputOption::VALUE_OPTIONAL, 'Taille du lot.', 500)
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Simulation sans suppression.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $years = (int)($input->getOption('years') ?? $this->retentionYears);
        $batch = (int)$input->getOption('batch');
        $dryRun = (bool)$input->getOption('dry-run');

        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $before = (new \DateTimeImmutable())->modify(sprintf('-%d years', $years));

        $output->writeln(sprintf(
            'Suppression des rapports antérieurs au %s | Batch=%d | Dry-run=%s',
            $before->format('Y-m-d H:i:s'),
            $batch,
            $dryRun ? 'OUI' : 'NON'
        ));

        $stats = $this->manager->purge($before, $batch, $dryRun);

        $output->writeln(sprintf(
            'Candidats=%d | Rapports supprimés=%d | Fichiers supprimés=%d | Fichiers manquants=%d',
            $stats['candidates'],
            $stats['reports_deleted'],
            $stats['files_deleted'],
            $stats['files_missing'],
        ));

        $this->release();
        return Command::SUCCESS;
    }
}
