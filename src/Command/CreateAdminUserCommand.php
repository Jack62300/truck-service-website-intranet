<?php

namespace App\Command;

use App\Entity\User;
use App\Entity\Fonction;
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
        /** 🔐 Données ADMIN — MODIFIER ICI SI BESOIN */
        $email = 'devunity62400@gmail.com';
        $prenom = 'Benoit';
        $nom = 'Delobel';
        $matricule = 'ADMIN001';
        $plainPassword = '@_TonyBenoit62300';
        $role = 'ROLE_ADMIN';
        $fonctionLabel = 'Agent de sécurité';

        /** 🔎 Vérifier si l’utilisateur existe déjà */
        $existingUser = $this->em
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        if ($existingUser) {
            $output->writeln('<comment>L’utilisateur admin existe déjà. Aucune action effectuée.</comment>');
            return Command::SUCCESS;
        }

        /** 🔎 Récupération de la fonction */
        $fonction = $this->fonctionRepository->findOneBy([
            'label' => $fonctionLabel,
            'active' => true,
        ]);

        if (!$fonction) {
            $output->writeln(sprintf(
                '<error>La fonction "%s" n’existe pas ou n’est pas active.</error>',
                $fonctionLabel
            ));
            return Command::FAILURE;
        }

        /** 👤 Création utilisateur */
        $user = new User();
        $user->setEmail($email);
        $user->setPrenom($prenom);
        $user->setNom($nom);
        $user->setMatricule($matricule);
        $user->setFonction($fonction);
        $user->setRoles([$role]);
        $user->setIsTwoFactorEnabled(false);
        $user->setTwoFactorRequired(false);

        $hashedPassword = $this->passwordHasher->hashPassword($user, $plainPassword);
        $user->setPassword($hashedPassword);

        $this->em->persist($user);
        $this->em->flush();

        /** ✅ Sortie */
        $output->writeln('<info>Utilisateur administrateur créé avec succès.</info>');
        $output->writeln(sprintf('Email : %s', $email));
        $output->writeln(sprintf('Nom : %s %s', $prenom, $nom));
        $output->writeln(sprintf('Fonction : %s', $fonctionLabel));
        $output->writeln(sprintf('Rôle : %s', $role));

        return Command::SUCCESS;
    }
}
