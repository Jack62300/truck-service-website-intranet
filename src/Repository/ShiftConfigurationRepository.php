<?php

namespace App\Repository;

use App\Entity\ShiftConfiguration;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShiftConfiguration>
 */
class ShiftConfigurationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShiftConfiguration::class);
    }

    public function findByType(string $type): ?ShiftConfiguration
    {
        return $this->findOneBy(['shiftType' => $type]);
    }

    public function findDayShift(): ?ShiftConfiguration
    {
        return $this->findByType(ShiftConfiguration::SHIFT_DAY);
    }

    public function findNightShift(): ?ShiftConfiguration
    {
        return $this->findByType(ShiftConfiguration::SHIFT_NIGHT);
    }

    /**
     * Retourne tous les postes indexés par type
     * @return array<string, ShiftConfiguration>
     */
    public function findAllIndexedByType(): array
    {
        $shifts = $this->findAll();
        $indexed = [];

        foreach ($shifts as $shift) {
            $indexed[$shift->getShiftType()] = $shift;
        }

        return $indexed;
    }

    /**
     * Détermine le poste actuel basé sur l'heure
     */
    public function getCurrentShift(): ?ShiftConfiguration
    {
        $now = new \DateTime();
        $shifts = $this->findAll();

        foreach ($shifts as $shift) {
            if ($shift->isTimeInShift($now)) {
                return $shift;
            }
        }

        return null;
    }

    /**
     * Initialise les postes par défaut si non existants
     */
    public function initializeDefaults(): void
    {
        $em = $this->getEntityManager();

        // Poste de jour par défaut : 05:00 - 17:00
        if (!$this->findDayShift()) {
            $dayShift = new ShiftConfiguration();
            $dayShift->setShiftType(ShiftConfiguration::SHIFT_DAY);
            $dayShift->setLabel('Jour');
            $dayShift->setStartTime(new \DateTime('05:00'));
            $dayShift->setEndTime(new \DateTime('17:00'));
            $em->persist($dayShift);
        }

        // Poste de nuit par défaut : 17:00 - 05:00
        if (!$this->findNightShift()) {
            $nightShift = new ShiftConfiguration();
            $nightShift->setShiftType(ShiftConfiguration::SHIFT_NIGHT);
            $nightShift->setLabel('Nuit');
            $nightShift->setStartTime(new \DateTime('17:00'));
            $nightShift->setEndTime(new \DateTime('05:00'));
            $em->persist($nightShift);
        }

        $em->flush();
    }
}
