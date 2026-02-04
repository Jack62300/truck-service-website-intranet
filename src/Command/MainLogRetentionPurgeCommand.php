<?php

namespace App\Command;

use App\Repository\MainLogRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:mainlog:retention:purge',
    description: 'Suppression définitive RGPD des mains courantes clôturées après X années.'
)]
class MainLogRetentionPurgeCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private readonly MainLogRepository $repo,
        private readonly EntityManagerInterface $em,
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

        $before = (new \DateTimeImmutable())->modify(sprintf('-%d years', $years));

        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $logs = $this->repo->findClosedBefore($before, $batch);

        $output->writeln(sprintf(
            'Main courantes clôturées avant %s | Batch=%d | Dry-run=%s | Candidats=%d',
            $before->format('Y-m-d H:i:s'),
            $batch,
            $dryRun ? 'OUI' : 'NON',
            count($logs)
        ));

        if ($dryRun) {
            return Command::SUCCESS;
        }

        // Suppression via remove en batch avec clear pour éviter memory leak
        $deleted = 0;
        $batchSize = 50; // Traiter par petits lots pour économiser la mémoire
        $i = 0;

        foreach ($logs as $log) {
            $this->em->remove($log);
            $i++;
            $deleted++;

            // Flush et clear tous les 50 éléments pour libérer la mémoire
            if ($i % $batchSize === 0) {
                $this->em->flush();
                $this->em->clear();
                gc_collect_cycles(); // Force garbage collection
            }
        }

        // Flush final pour les éléments restants
        $this->em->flush();
        $this->em->clear();

        $output->writeln(sprintf('Supprimées: %d', $deleted));

        $this->release();
        return Command::SUCCESS;
    }
}
