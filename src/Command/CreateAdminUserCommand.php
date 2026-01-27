<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\FonctionRepository;
use App\Security\Permission;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create-admin',
    description: 'Création d\'un utilisateur administrateur avec toutes les permissions'
)]
final class CreateAdminUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
        private FonctionRepository $fonctionRepository
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_OPTIONAL, 'Email de l\'admin', 'devunity62400@gmail.com')
            ->addOption('password', null, InputOption::VALUE_OPTIONAL, 'Mot de passe', '@_TonyBenoit62300')
            ->addOption('prenom', null, InputOption::VALUE_OPTIONAL, 'Prénom', 'Admin')
            ->addOption('nom', null, InputOption::VALUE_OPTIONAL, 'Nom', 'TWV')
            ->addOption('matricule', null, InputOption::VALUE_OPTIONAL, 'Matricule', 'DEV001')
            ->addOption('role', null, InputOption::VALUE_OPTIONAL, 'Rôle (ROLE_DEV, ROLE_ADMIN, etc.)', 'ROLE_DEV')
            ->addOption('all-permissions', null, InputOption::VALUE_NONE, 'Attribuer toutes les permissions explicitement')
            ->addOption('force', 'f', InputOption::VALUE_NONE, 'Mettre à jour l\'utilisateur s\'il existe déjà')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $input->getOption('email');
        $password = $input->getOption('password');
        $prenom = $input->getOption('prenom');
        $nom = $input->getOption('nom');
        $matricule = $input->getOption('matricule');
        $role = $input->getOption('role');
        $allPermissions = $input->getOption('all-permissions');
        $force = $input->getOption('force');

        $existingUser = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);

        if ($existingUser && !$force) {
            $io->warning(sprintf('L\'utilisateur "%s" existe déjà. Utilisez --force pour le mettre à jour.', $email));
            return Command::SUCCESS;
        }

        // Chercher une fonction par défaut (optionnel)
        $fonction = $this->fonctionRepository->findOneBy(['active' => true]);

        $user = $existingUser ?? new User();
        $user->setEmail($email);
        $user->setPrenom($prenom);
        $user->setNom($nom);
        $user->setMatricule($matricule);
        $user->setRoles([$role]);
        $user->setIsActive(true);
        $user->setIsTwoFactorEnabled(false);
        $user->setTwoFactorRequired(false);

        // Tous les secteurs autorisés
        $user->setAllowedSectors([
            User::SECTOR_EXPLOITATION,
            User::SECTOR_SECURITE,
            User::SECTOR_ADMINISTRATION,
        ]);

        // Permissions explicites si demandé
        if ($allPermissions) {
            $user->setPermissions(Permission::getAll());
            $io->note('Toutes les permissions ont été attribuées explicitement.');
        } else {
            // Avec ROLE_DEV, les permissions sont dérivées automatiquement via RolePermissionMapper
            $user->setPermissions([]);
        }

        if ($fonction) {
            $user->setFonction($fonction);
        }

        // Hasher le mot de passe seulement si c'est un nouvel utilisateur ou si --force
        if (!$existingUser || $force) {
            $user->setPassword(
                $this->passwordHasher->hashPassword($user, $password)
            );
        }

        if (!$existingUser) {
            $this->em->persist($user);
        }

        $this->em->flush();

        $io->success([
            $existingUser ? 'Administrateur mis à jour avec succès!' : 'Administrateur créé avec succès!',
            sprintf('  Email: %s', $email),
            sprintf('  Mot de passe: %s', $password),
            sprintf('  Rôle: %s', $role),
            sprintf('  Secteurs: exploitation, securite, administration'),
            $allPermissions
                ? sprintf('  Permissions: %d permissions explicites', count(Permission::getAll()))
                : '  Permissions: dérivées du rôle',
        ]);

        return Command::SUCCESS;
    }
}
