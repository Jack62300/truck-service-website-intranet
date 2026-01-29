<?php

namespace App\Command;

use App\Entity\KeyLoan;
use App\Repository\KeyLoanRepository;
use App\Service\AlertNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:check-key-loans',
    description: 'Vérifie les prêts de clefs de plus d\'1 heure et crée des alertes internes'
)]
class CheckKeyLoansCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private KeyLoanRepository $keyLoanRepo,
        private EntityManagerInterface $em,
        private AlertNotificationService $alertService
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
        $io->title('🔑 Vérification des prêts de clefs');

        $now = new \DateTimeImmutable();
        $oneHourAgo = $now->modify('-1 hour');

        // Récupérer les prêts non retournés, prêtés depuis >1h,
        // et dont la dernière alerte date de >1h (ou jamais alertés)
        $qb = $this->em->createQueryBuilder();
        $activeLoans = $qb->select('kl')
            ->from(\App\Entity\KeyLoan::class, 'kl')
            ->where('kl.returnedAt IS NULL')
            ->andWhere('kl.loanedAt <= :oneHourAgo')
            ->andWhere('kl.lastAlertAt IS NULL OR kl.lastAlertAt <= :alertLimit')
            ->setParameter('oneHourAgo', $oneHourAgo)
            ->setParameter('alertLimit', $oneHourAgo)
            ->getQuery()
            ->getResult();

        if (empty($activeLoans)) {
            $io->success('Aucun prêt de clef nécessitant une alerte.');
            return Command::SUCCESS;
        }

        $io->info(sprintf('%d prêt(s) de clef nécessitant une alerte', count($activeLoans)));

        $alertsCreated = 0;

        foreach ($activeLoans as $loan) {
            /** @var KeyLoan $loan */
            $loanedAt = $loan->getLoanedAt();
            $diff = $now->getTimestamp() - $loanedAt->getTimestamp();
            $hoursDiff = $diff / 3600;

            $keyNumber = $loan->getKeyEntity()->getNumber();
            $keyDescription = $loan->getKeyEntity()->getDescription();
            $borrower = $loan->getBorrowerName();
            $isRelance = $loan->isAlertSent();

            $io->warning(sprintf(
                '%s Clef #%s (%s) - Prêtée depuis %.1f heures à %s',
                $isRelance ? '[RELANCE]' : '[NOUVEAU]',
                $keyNumber,
                $keyDescription,
                $hoursDiff,
                $borrower
            ));

            try {
                $this->alertService->createKeyLoanAlert($loan, $hoursDiff);

                $loan->setAlertSent(true);
                $loan->setLastAlertAt($now);
                $this->em->flush();

                $io->success(sprintf('Alerte créée pour la clef #%s', $keyNumber));
                $alertsCreated++;
            } catch (\Exception $e) {
                $io->error(sprintf(
                    'Erreur lors de la création de l\'alerte pour la clef #%s: %s',
                    $keyNumber,
                    $e->getMessage()
                ));
            }
        }

        $io->newLine();
        $io->success(sprintf('%d alerte(s) créée(s)', $alertsCreated));

        $this->release();
        return Command::SUCCESS;
    }
}
