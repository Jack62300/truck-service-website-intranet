<?php

namespace App\Command;

use App\Entity\Fonction;
use App\Repository\FonctionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:setup',
    description: 'Initialisation des données de référence (fonctions)'
)]
final class AppSetupCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private FonctionRepository $fonctionRepository
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        /**
         * 🔑 Liste officielle des fonctions métier
         * (idempotente, modifiable sans risque)
         */
        $defaultFonctions = [
            'Responsable',
            'Agent de sécurité',
            'Agent d\'exploitation',
        ];

        foreach ($defaultFonctions as $label) {
            $fonction = $this->fonctionRepository->findOneBy([
                'label' => $label,
            ]);

            if ($fonction) {
                $output->writeln(sprintf(
                    '<comment>Fonction déjà existante : %s</comment>',
                    $label
                ));
                continue;
            }

            $fonction = new Fonction();
            $fonction->setLabel($label);
            $fonction->setActive(true);

            $this->em->persist($fonction);

            $output->writeln(sprintf(
                '<info>Fonction créée : %s</info>',
                $label
            ));
        }

        $this->em->flush();

        $output->writeln('<info>Initialisation des fonctions terminée.</info>');

        return Command::SUCCESS;
    }
}
