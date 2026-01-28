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

        // Récupérer tous les prêts non retournés et sans alerte envoyée
        $activeLoans = $this->keyLoanRepo->findBy([
            'returnedAt' => null,
            'alertSent' => false,
        ]);

        if (empty($activeLoans)) {
            $io->success('✅ Aucun prêt de clef actif sans alerte.');
            return Command::SUCCESS;
        }

        $io->info(sprintf('📋 %d prêt(s) de clef actif(s) trouvé(s)', count($activeLoans)));

        $now = new \DateTimeImmutable();
        $alertsCreated = 0;

        foreach ($activeLoans as $loan) {
            /** @var KeyLoan $loan */
            $loanedAt = $loan->getLoanedAt();
            $diff = $now->getTimestamp() - $loanedAt->getTimestamp();
            $hoursDiff = $diff / 3600;

            $keyNumber = $loan->getKeyEntity()->getNumber();
            $keyDescription = $loan->getKeyEntity()->getDescription();
            $borrower = $loan->getBorrowerName();

            if ($hoursDiff >= 1.0) {
                $io->warning(sprintf(
                    '⚠️  Clef #%s (%s) - Prêtée depuis %.1f heures à %s',
                    $keyNumber,
                    $keyDescription,
                    $hoursDiff,
                    $borrower
                ));

                try {
                    // Création d'une alerte interne (remplace l'email)
                    $this->alertService->createKeyLoanAlert($loan, $hoursDiff);

                    // Marquer l'alerte comme envoyée
                    $loan->setAlertSent(true);
                    $this->em->flush();

                    $io->success(sprintf('🔔 Alerte créée pour la clef #%s', $keyNumber));
                    $alertsCreated++;
                } catch (\Exception $e) {
                    $io->error(sprintf(
                        '❌ Erreur lors de la création de l\'alerte pour la clef #%s: %s',
                        $keyNumber,
                        $e->getMessage()
                    ));
                }
            } else {
                $io->text(sprintf(
                    '  Clef #%s (%s) - Prêtée depuis %.1f heures (< 1h, pas d\'alerte)',
                    $keyNumber,
                    $keyDescription,
                    $hoursDiff
                ));
            }
        }

        $io->newLine();
        if ($alertsCreated > 0) {
            $io->success(sprintf('✅ %d alerte(s) créée(s) avec succès', $alertsCreated));
        } else {
            $io->info('ℹ️  Aucune alerte à créer (tous les prêts < 1 heure)');
        }

        $this->release();
        return Command::SUCCESS;
    }
}
