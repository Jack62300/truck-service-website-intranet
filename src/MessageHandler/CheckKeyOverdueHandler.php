<?php

namespace App\MessageHandler;

use App\Entity\Key;
use App\Message\CheckKeyOverdueMessage;
use App\Repository\KeyLoanRepository;
use App\Service\KeyOverdueMailer;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class CheckKeyOverdueHandler
{
    private EntityManagerInterface $em;
    private KeyLoanRepository $loanRepository;
    private KeyOverdueMailer $mailer;
    private int $overdueMinutes;

    public function __construct(
        EntityManagerInterface $em,
        KeyLoanRepository $loanRepository,
        KeyOverdueMailer $mailer,
        int $overdueMinutes
    ) {
        $this->em = $em;
        $this->loanRepository = $loanRepository;
        $this->mailer = $mailer;
        $this->overdueMinutes = $overdueMinutes;
    }

    public function __invoke(CheckKeyOverdueMessage $message): void
    {
        $keyId = $message->getKeyId();

        $key = $this->em->getRepository(Key::class)->find($keyId);
        if (!$key || $key->isAvailable()) {
            return;
        }

        $loan = $this->loanRepository->findOpenLoanForKey($keyId);
        if (!$loan || $loan->isReturned()) {
            return;
        }

        $borrowedAt = $loan->getCreatedAt(); // adapte si nécessaire
        if (!$borrowedAt) {
            return;
        }

        $limitDate = new \DateTimeImmutable(
            sprintf('-%d minutes', $this->overdueMinutes)
        );

        if ($borrowedAt > $limitDate) {
            return;
        }

        $this->mailer->sendOverdueEmail(
            $key->getNumber(),
            $key->getDescription(),
            $loan->getBorrowerName(),
            $loan->getPlateOrService(),
            $borrowedAt
        );
    }
}
