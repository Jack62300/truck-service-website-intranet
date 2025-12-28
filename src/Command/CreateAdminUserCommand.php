<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\FonctionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create-admin',
    description: 'Création automatique de l’utilisateur administrateur par défaut'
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

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = 'devunity62400@gmail.com';
        $prenom = 'Benoit';
        $nom = 'Delobel';
        $matricule = 'ADMIN001';
        $plainPassword = '@_TonyBenoit62300';
        $role = 'ROLE_ADMIN';
        $fonctionLabel = 'Agent de sécurité';

        if ($this->em->getRepository(User::class)->findOneBy(['email' => $email])) {
            $output->writeln('<comment>Admin déjà existant.</comment>');
            return Command::SUCCESS;
        }

        $fonction = $this->fonctionRepository->findOneBy([
            'label' => $fonctionLabel,
            'active' => true,
        ]);

        if (!$fonction) {
            $output->writeln('<error>Fonction inexistante.</error>');
            return Command::FAILURE;
        }

        $user = new User();
        $user->setEmail($email);
        $user->setPrenom($prenom);
        $user->setNom($nom);
        $user->setMatricule($matricule);
        $user->setFonction($fonction);
        $user->setRoles([$role]);
        $user->setIsTwoFactorEnabled(false);
        $user->setTwoFactorRequired(false);
        $user->setPassword(
            $this->passwordHasher->hashPassword($user, $plainPassword)
        );

        $this->em->persist($user);
        $this->em->flush();

        $output->writeln('<info>Administrateur créé avec succès.</info>');

        return Command::SUCCESS;
    }
}
