<?php

namespace App\Command;

use App\Repository\DriverBanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:driver-ban:archive-expired',
    description: 'Archive les bannissements de chauffeurs expirés'
)]
class DriverBanArchiveExpiredCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private readonly DriverBanRepository $repository,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Simulation sans modification');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $io = new SymfonyStyle($input, $output);
        $dryRun = (bool) $input->getOption('dry-run');

        $io->title('Archivage des bannissements expirés');

        $expiredBans = $this->repository->findExpired();
        $count = count($expiredBans);

        if ($count === 0) {
            $io->success('Aucun bannissement expiré à archiver.');
            return Command::SUCCESS;
        }

        $io->info(sprintf('Trouvé %d bannissement(s) expiré(s)', $count));

        if ($dryRun) {
            $io->warning('Mode simulation activé - aucune modification effectuée');
            foreach ($expiredBans as $ban) {
                $io->writeln(sprintf(
                    '  - [DRY-RUN] Archiverait: %s (%s) - expiré le %s',
                    $ban->getDriverFullName(),
                    $ban->getPlate(),
                    $ban->getExpiresAt()->format('d/m/Y H:i')
                ));
            }
        } else {
            foreach ($expiredBans as $ban) {
                $ban->archive();
                $io->writeln(sprintf(
                    '  - Archivé: %s (%s)',
                    $ban->getDriverFullName(),
                    $ban->getPlate()
                ));
            }
            $this->em->flush();
            $io->success(sprintf('%d bannissement(s) archivé(s) avec succès.', $count));
        }

        $this->release();
        return Command::SUCCESS;
    }
}
