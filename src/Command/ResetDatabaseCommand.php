<?php

namespace App\Command;

use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:reset-database',
    description: 'Reset the database to a clean state (like fresh install)',
)]
class ResetDatabaseCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private Connection $connection,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Force the reset without confirmation')
            ->addOption('create-admin', null, InputOption::VALUE_NONE, 'Create a default admin user after reset')
            ->addOption('admin-email', null, InputOption::VALUE_OPTIONAL, 'Admin email', 'admin@twv.fr')
            ->addOption('admin-password', null, InputOption::VALUE_OPTIONAL, 'Admin password', 'admin123')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->warning([
            'ATTENTION: Cette commande va SUPPRIMER TOUTES LES DONNEES de la base de données!',
            'Cette action est IRREVERSIBLE.',
        ]);

        if (!$input->getOption('force')) {
            if (!$io->confirm('Etes-vous SUR de vouloir continuer?', false)) {
                $io->info('Operation annulee.');
                return Command::SUCCESS;
            }

            // Double confirmation
            $confirmation = $io->ask('Tapez "RESET" pour confirmer');
            if ($confirmation !== 'RESET') {
                $io->error('Confirmation incorrecte. Operation annulee.');
                return Command::FAILURE;
            }
        }

        $io->section('Reinitialisation de la base de donnees...');

        try {
            // 1. Désactiver les contraintes de clé étrangère
            $io->text('Desactivation des contraintes de cle etrangere...');
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');

            // 2. Récupérer toutes les tables
            $tables = $this->connection->createSchemaManager()->listTableNames();

            // Exclure la table des migrations
            $tables = array_filter($tables, fn($table) => $table !== 'doctrine_migration_versions');

            $io->text(sprintf('Tables trouvees: %d', count($tables)));

            // 3. Vider chaque table et reset auto-increment
            $io->progressStart(count($tables));
            foreach ($tables as $table) {
                // TRUNCATE remet l'auto-increment à 0
                $this->connection->executeStatement(sprintf('TRUNCATE TABLE `%s`', $table));
                $io->progressAdvance();
            }
            $io->progressFinish();

            // 4. Réactiver les contraintes
            $io->text('Reactivation des contraintes de cle etrangere...');
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

            $io->success('Base de donnees reinitialisee avec succes!');

            // 5. Créer l'admin par défaut si demandé
            if ($input->getOption('create-admin')) {
                $io->section('Creation de l\'utilisateur administrateur...');
                $this->createDefaultAdmin(
                    $input->getOption('admin-email'),
                    $input->getOption('admin-password'),
                    $io
                );
            }

            // 6. Afficher le résumé
            $io->section('Resume');
            $io->listing([
                sprintf('%d tables videes', count($tables)),
                'Tous les IDs remis a 0',
                $input->getOption('create-admin') ? 'Utilisateur admin cree' : 'Aucun utilisateur cree',
            ]);

            $io->note([
                'La base de donnees est maintenant vide.',
                'Vous pouvez creer un nouvel utilisateur avec: php bin/console app:reset-database --create-admin',
                'Ou manuellement via l\'interface d\'administration.',
            ]);

        } catch (\Exception $e) {
            // S'assurer de réactiver les contraintes en cas d'erreur
            $this->connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

            $io->error([
                'Une erreur est survenue:',
                $e->getMessage(),
            ]);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }

    private function createDefaultAdmin(string $email, string $password, SymfonyStyle $io): void
    {
        // Créer l'admin directement via SQL pour éviter les dépendances d'entité
        $hashedPassword = $this->passwordHasher->hashPassword(
            new \App\Entity\User(),
            $password
        );

        $this->connection->executeStatement(
            'INSERT INTO user (email, roles, password, prenom, nom, matricule, is_active, permissions, allowed_sectors, is_two_factor_enabled, two_factor_required)
             VALUES (:email, :roles, :password, :prenom, :nom, :matricule, :is_active, :permissions, :allowed_sectors, :is_two_factor_enabled, :two_factor_required)',
            [
                'email' => $email,
                'roles' => json_encode(['ROLE_DEV']),
                'password' => $hashedPassword,
                'prenom' => 'Admin',
                'nom' => 'TWV',
                'matricule' => 'ADMIN001',
                'is_active' => 1,
                'permissions' => json_encode([]),
                'allowed_sectors' => json_encode(['exploitation', 'securite', 'administration']),
                'is_two_factor_enabled' => 0,
                'two_factor_required' => 0,
            ]
        );

        $io->success([
            'Utilisateur administrateur cree:',
            sprintf('  Email: %s', $email),
            sprintf('  Mot de passe: %s', $password),
            '  Role: ROLE_DEV (acces complet)',
        ]);
    }
}
