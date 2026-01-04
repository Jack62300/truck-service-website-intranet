<?php

namespace App\Command;

use App\Entity\ParkingSpot;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:parking:init',
    description: 'Crée les emplacements P1/P2 en base si absents.'
)]
class ParkingInitCommand extends Command
{
    public function __allConstruct(EntityManagerInterface $em) {}

    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        // Ajuste ces tailles à tes besoins réels
        $p1Max = 94;
        $p2Max = 96;

        // P2 frigo : d’après ton plan, 81..96
        $frigoMin = 81;
        $frigoMax = 96;

        // Create P1
        for ($i=1; $i<=$p1Max; $i++) {
            $exists = $this->em->getRepository(ParkingSpot::class)->findOneBy(['parking' => ParkingSpot::P1, 'number' => $i]);
            if ($exists) continue;

            $s = (new ParkingSpot())
                ->setParking(ParkingSpot::P1)
                ->setNumber($i)
                ->setIsFrigo(false);

            $this->em->persist($s);
        }

        // Create P2
        for ($i=1; $i<=$p2Max; $i++) {
            $exists = $this->em->getRepository(ParkingSpot::class)->findOneBy(['parking' => ParkingSpot::P2, 'number' => $i]);
            if ($exists) continue;

            $isFrigo = ($i >= $frigoMin && $i <= $frigoMax);
            $s = (new ParkingSpot())
                ->setParking(ParkingSpot::P2)
                ->setNumber($i)
                ->setIsFrigo($isFrigo);

            $this->em->persist($s);
        }

        $this->em->flush();

        $output->writeln('OK: emplacements initialisés.');
        return Command::SUCCESS;
    }
}
