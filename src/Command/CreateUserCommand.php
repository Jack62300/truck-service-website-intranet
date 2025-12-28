<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:user:create',
    description: 'Créer un utilisateur TWV'
)]
final class CreateUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::OPTIONAL, 'Email de l’utilisateur')
            ->addOption('role', null, InputOption::VALUE_OPTIONAL, 'Rôle principal', 'ROLE_USER')
            ->addOption('force-2fa', null, InputOption::VALUE_NONE, 'Rendre la 2FA obligatoire');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $helper = $this->getHelper('question');

        /* ========= EMAIL ========= */
        $email = $input->getArgument('email');
        if (!$email) {
            $emailQuestion = new Question('Email : ');
            $email = $helper->ask($input, $output, $emailQuestion);
        }

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $output->writeln('<error>Email invalide.</error>');
            return Command::FAILURE;
        }

        /* ========= PRENOM ========= */
        $prenom = $helper->ask($input, $output, new Question('Prénom : '));
        if (!$prenom) {
            $output->writeln('<error>Le prénom est obligatoire.</error>');
            return Command::FAILURE;
        }

        /* ========= NOM ========= */
        $nom = $helper->ask($input, $output, new Question('Nom : '));
        if (!$nom) {
            $output->writeln('<error>Le nom est obligatoire.</error>');
            return Command::FAILURE;
        }

        /* ========= FONCTION ========= */
        $fonction = $helper->ask($input, $output, new Question('Fonction : '));
        if (!$fonction) {
            $output->writeln('<error>La fonction est obligatoire.</error>');
            return Command::FAILURE;
        }

        /* ========= MATRICULE ========= */
        $matricule = $helper->ask($input, $output, new Question('Matricule : '));
        if (!$matricule) {
            $output->writeln('<error>Le matricule est obligatoire.</error>');
            return Command::FAILURE;
        }

        /* ========= PASSWORD ========= */
        $passwordQuestion = new Question('Mot de passe : ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setHiddenFallback(false);
        $password = $helper->ask($input, $output, $passwordQuestion);

        if (!$password || strlen($password) < 8) {
            $output->writeln('<error>Mot de passe trop court (min 8 caractères).</error>');
            return Command::FAILURE;
        }

        /* ========= ROLE ========= */
        $roleOption = strtoupper($input->getOption('role'));
        $allowedRoles = ['ROLE_USER', 'ROLE_ADMIN'];

        if (!in_array($roleOption, $allowedRoles, true)) {
            $roleQuestion = new ChoiceQuestion(
                'Choisir un rôle',
                $allowedRoles,
                0
            );
            $roleOption = $helper->ask($input, $output, $roleQuestion);
        }

        /* ========= USER ========= */
        $user = new User();
        $user->setEmail($email);
        $user->setPrenom($prenom);
        $user->setNom($nom);
        $user->setFonction($fonction);
        $user->setMatricule($matricule);
        $user->setRoles([$roleOption]);
        $user->setIsTwoFactorEnabled(false);
        $user->setTwoFactorRequired(
            (bool) $input->getOption('force-2fa')
        );

        $hashedPassword = $this->passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);

        $this->em->persist($user);
        $this->em->flush();

        /* ========= OUTPUT ========= */
        $output->writeln('');
        $output->writeln('<info>Utilisateur créé avec succès.</info>');
        $output->writeln('Nom complet : ' . $prenom . ' ' . $nom);
        $output->writeln('Fonction : ' . $fonction);
        $output->writeln('Matricule : ' . $matricule);
        $output->writeln('Email : ' . $email);
        $output->writeln('Rôle : ' . $roleOption);
        $output->writeln('2FA obligatoire : ' . ($user->isTwoFactorRequired() ? 'OUI' : 'NON'));

        return Command::SUCCESS;
    }
}
