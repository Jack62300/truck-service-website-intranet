<?php

namespace App\Command;

use App\Repository\KeyLoanRepository;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:check-unreturned-keys',
    description: 'Vérifie les clefs non restituées depuis plus d\'1 heure et envoie des emails',
)]
class CheckUnreturnedKeysCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private KeyLoanRepository $keyLoanRepository,
        private EmailNotificationService $emailService,
        private EntityManagerInterface $em
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $io = new SymfonyStyle($input, $output);

        // Calculer la date limite (1 heure avant maintenant)
        $oneHourAgo = new \DateTimeImmutable('-1 hour');

        // Récupérer les prêts non restitués depuis >1h et dont la dernière alerte date de >1h
        $qb = $this->em->createQueryBuilder();
        $qb->select('kl')
            ->from('App\Entity\KeyLoan', 'kl')
            ->where('kl.returnedAt IS NULL')
            ->andWhere('kl.loanedAt <= :oneHourAgo')
            ->andWhere('kl.lastAlertAt IS NULL OR kl.lastAlertAt <= :oneHourAgo')
            ->setParameter('oneHourAgo', $oneHourAgo);

        $unreturnedLoans = $qb->getQuery()->getResult();

        if (empty($unreturnedLoans)) {
            $io->success('Aucune clef non restituée depuis plus d\'1 heure.');
            return Command::SUCCESS;
        }

        $io->note(sprintf('Trouvé %d clef(s) non restituée(s) depuis plus d\'1 heure', count($unreturnedLoans)));

        $sentCount = 0;
        foreach ($unreturnedLoans as $loan) {
            try {
                $this->emailService->sendUnreturnedKeyEmail(
                    $loan->getId(),
                    $loan->getAgent()->getPrenom() . ' ' . $loan->getAgent()->getNom(),
                    $loan->getKeyEntity()->getNumber() . ' - ' . $loan->getKeyEntity()->getDescription(),
                    $loan->getLoanedAt()
                );

                // Marquer l'alerte comme envoyée
                $loan->setAlertSent(true);
                $loan->setLastAlertAt(new \DateTimeImmutable());
                $sentCount++;

                $io->writeln(sprintf(
                    '  → Email envoyé pour la clef "%s" empruntée par %s',
                    $loan->getKeyEntity()->getNumber(),
                    $loan->getAgent()->getPrenom() . ' ' . $loan->getAgent()->getNom()
                ));
            } catch (\Exception $e) {
                $io->error(sprintf(
                    'Erreur lors de l\'envoi de l\'email pour le prêt #%d: %s',
                    $loan->getId(),
                    $e->getMessage()
                ));
            }
        }

        $this->em->flush();

        $io->success(sprintf('%d email(s) envoyé(s) avec succès.', $sentCount));

        $this->release();
        return Command::SUCCESS;
    }
}
