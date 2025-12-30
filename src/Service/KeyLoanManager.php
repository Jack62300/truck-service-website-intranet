<?php

namespace App\Service;

use App\Entity\Key;
use App\Entity\KeyLoan;
use App\Entity\User;
use App\Repository\KeyLoanRepository;
use Doctrine\ORM\EntityManagerInterface;

class KeyLoanManager
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly KeyLoanRepository $loanRepo,
        private readonly MainLogManager $mainLogManager
    ) {}

    public function loan(Key $key, User $agent, string $borrowerName, string $plateOrService): KeyLoan
    {
        if (!$key->isAvailable()) {
            throw new \RuntimeException('Clé déjà prêtée.');
        }

        $loan = new KeyLoan();
        $loan->setKeyEntity($key);
        $loan->setAgent($agent);
        $loan->setBorrowerName(trim($borrowerName));
        $loan->setPlateOrService(trim($plateOrService));

        $key->setIsAvailable(false);

        $this->em->persist($loan);
        $this->em->flush();

        // Main courante
        $log = $this->mainLogManager->getOrCreateCurrentMainLog($agent);
        $this->mainLogManager->addEntry(
            $log,
            $agent,
            sprintf(
                "Gestion clés — PRÊT : Clé %s (%s) prêtée à %s (%s).",
                $key->getNumber(),
                $key->getDescription(),
                $loan->getBorrowerName(),
                $loan->getPlateOrService()
            ),
            false,
            null
        );

        return $loan;
    }

    public function restitute(Key $key, User $agent): KeyLoan
    {
        $loan = $this->loanRepo->findOpenLoanForKey($key->getId() ?? 0);
        if (!$loan) {
            throw new \RuntimeException('Aucun prêt actif pour cette clé.');
        }

        if ($loan->isReturned()) {
            throw new \RuntimeException('Déjà restituée.');
        }

        $loan->setReturnedAt(new \DateTimeImmutable());
        $key->setIsAvailable(true);

        $this->em->flush();

        // Main courante
        $log = $this->mainLogManager->getOrCreateCurrentMainLog($agent);
        $this->mainLogManager->addEntry(
            $log,
            $agent,
            sprintf(
                "Gestion clés — RESTITUTION : Clé %s (%s) restituée. (Emprunteur: %s / %s)",
                $key->getNumber(),
                $key->getDescription(),
                $loan->getBorrowerName(),
                $loan->getPlateOrService()
            ),
            false,
            null
        );

        return $loan;
    }
}
