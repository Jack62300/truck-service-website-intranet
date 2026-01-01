<?php

namespace App\Command;

use App\Entity\ControleItem;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:init-controle-items', description: 'Initialise les items de checklist pour le contrôle véhicule')]
class InitControleItemsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $items = [
            'Carrosserie / Rayures',
            'Pneus / Pression',
            'Batterie / Charge',
            'Freins / Fonctionnement',
            'Direction / Volant',
            'Klaxon',
            'Pare-brise / Protection',
            'Benne arrière (état, fermetue)',
            'Nettoyage intérieur',
            'Nettoyage extérieur',
        ];

        $repo = $this->em->getRepository(ControleItem::class);

        $pos = 1;
        foreach ($items as $libelle) {
            $existing = $repo->findOneBy(['libelle' => $libelle]);
            if ($existing) {
                $existing->setPosition($pos++);
                continue;
            }
            $i = (new ControleItem())
                ->setLibelle($libelle)
                ->setPosition($pos++)
                ->setActif(true);
            $this->em->persist($i);
        }

        $this->em->flush();
        $output->writeln('OK: items initialisés/actualisés.');
        return Command::SUCCESS;
    }
}
