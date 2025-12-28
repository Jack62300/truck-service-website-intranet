<?php

namespace App\Command;

use App\Entity\Fonction;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:setup',
    description: 'Initialisation des données de référence'
)]
final class AppSetupCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $fonctions = [
            'Responsable',
            'Agent de sécurité',
            'Agent d\'exploitation',
        ];

        foreach ($fonctions as $libelle) {
            $exists = $this->em
                ->getRepository(Fonction::class)
                ->findOneBy(['libelle' => $libelle]);

            if (!$exists) {
                $fonction = new Fonction();
                $fonction->setLibelle($libelle);
                $this->em->persist($fonction);

                $output->writeln("Fonction créée : $libelle");
            }
        }

        $this->em->flush();

        $output->writeln('<info>Initialisation terminée.</info>');

        return Command::SUCCESS;
    }
}
