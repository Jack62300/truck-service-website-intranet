<?php

namespace App\Command;

use App\Entity\User;
use App\Security\RolePermissionMapper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:migrate-permissions',
    description: 'Migre les rôles existants vers le nouveau système de permissions granulaires',
)]
class MigratePermissionsCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Prévisualiser les changements sans les appliquer')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Remplacer les permissions existantes (sinon, ajoute)')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $dryRun = $input->getOption('dry-run');
        $force = $input->getOption('force');

        $io->title('Migration des Permissions');

        if ($dryRun) {
            $io->note('Mode dry-run activé - aucune modification ne sera effectuée');
        }

        $userRepository = $this->entityManager->getRepository(User::class);
        $users = $userRepository->findAll();

        $io->info(sprintf('Traitement de %d utilisateurs...', count($users)));

        $stats = [
            'processed' => 0,
            'updated' => 0,
            'skipped' => 0,
            'errors' => 0,
        ];

        $io->progressStart(count($users));

        foreach ($users as $user) {
            try {
                $result = $this->processUser($user, $force, $dryRun);

                if ($result === 'updated') {
                    $stats['updated']++;
                } elseif ($result === 'skipped') {
                    $stats['skipped']++;
                }

                $stats['processed']++;
            } catch (\Exception $e) {
                $stats['errors']++;
                $io->error(sprintf('Erreur pour %s: %s', $user->getEmail(), $e->getMessage()));
            }

            $io->progressAdvance();
        }

        $io->progressFinish();

        if (!$dryRun) {
            $this->entityManager->flush();
            $io->success('Migration terminée et sauvegardée!');
        } else {
            $io->warning('Mode dry-run - aucune modification sauvegardée');
        }

        // Afficher les statistiques
        $io->section('Résumé');
        $io->table(
            ['Statistique', 'Valeur'],
            [
                ['Utilisateurs traités', $stats['processed']],
                ['Utilisateurs mis à jour', $stats['updated']],
                ['Utilisateurs ignorés', $stats['skipped']],
                ['Erreurs', $stats['errors']],
            ]
        );

        // Afficher le détail des migrations si dry-run
        if ($dryRun && $stats['updated'] > 0) {
            $io->section('Aperçu des migrations');

            foreach ($users as $user) {
                $roles = $user->getRoles();
                $newPermissions = RolePermissionMapper::getPermissionsForRoles($roles);
                $existingPermissions = $user->getPermissions();

                if (empty($newPermissions) && empty($existingPermissions)) {
                    continue;
                }

                $toAdd = array_diff($newPermissions, $existingPermissions);

                if (!empty($toAdd) || $force) {
                    $io->text(sprintf(
                        '<info>%s</info> (%s):',
                        $user->getEmail(),
                        implode(', ', $roles)
                    ));

                    if ($force) {
                        $io->text(sprintf('  Permissions: %d', count($newPermissions)));
                    } else {
                        $io->text(sprintf('  + %d nouvelles permissions', count($toAdd)));
                    }
                }
            }
        }

        return Command::SUCCESS;
    }

    private function processUser(User $user, bool $force, bool $dryRun): string
    {
        $roles = $user->getRoles();
        $newPermissions = RolePermissionMapper::getPermissionsForRoles($roles);
        $existingPermissions = $user->getPermissions();

        // Si pas de nouvelles permissions à ajouter
        if (empty($newPermissions) && !$force) {
            return 'skipped';
        }

        if ($force) {
            // Remplacer complètement les permissions
            $finalPermissions = $newPermissions;
        } else {
            // Fusionner avec les permissions existantes
            $finalPermissions = array_unique(array_merge($existingPermissions, $newPermissions));
        }

        // Vérifier s'il y a vraiment un changement
        sort($finalPermissions);
        $sortedExisting = $existingPermissions;
        sort($sortedExisting);

        if ($finalPermissions === $sortedExisting) {
            return 'skipped';
        }

        if (!$dryRun) {
            $user->setPermissions($finalPermissions);
        }

        return 'updated';
    }
}
