<?php

namespace App\Command;

use App\Entity\KeyLoan;
use App\Repository\KeyLoanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

#[AsCommand(
    name: 'app:check-key-loans',
    description: 'Vérifie les prêts de clefs de plus d\'1 heure et envoie des alertes par email'
)]
class CheckKeyLoansCommand extends Command
{
    public function __construct(
        private KeyLoanRepository $keyLoanRepo,
        private EntityManagerInterface $em,
        private MailerInterface $mailer,
        private ParameterBagInterface $params
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('🔑 Vérification des prêts de clefs');

        // Email de destination depuis .env
        $alertEmail = $_ENV['KEY_LOAN_ALERT_EMAIL'] ?? $_ENV['TASK_ALERT_TO'] ?? 'devunity62400@gmail.com';
        $io->info("Email d'alerte: $alertEmail");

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
        $alertsSent = 0;

        foreach ($activeLoans as $loan) {
            /** @var KeyLoan $loan */
            $loanedAt = $loan->getLoanedAt();
            $diff = $now->getTimestamp() - $loanedAt->getTimestamp();
            $hoursDiff = $diff / 3600;

            $keyNumber = $loan->getKeyEntity()->getNumber();
            $keyDescription = $loan->getKeyEntity()->getDescription();
            $borrower = $loan->getBorrowerName();
            $plateOrService = $loan->getPlateOrService();
            $agentName = $loan->getAgent()->getPrenom() . ' ' . $loan->getAgent()->getNom();

            if ($hoursDiff >= 1.0) {
                $io->warning(sprintf(
                    '⚠️  Clef #%s (%s) - Prêtée depuis %.1f heures à %s',
                    $keyNumber,
                    $keyDescription,
                    $hoursDiff,
                    $borrower
                ));

                try {
                    // Envoi de l'email
                    $this->sendAlert($loan, $alertEmail, $hoursDiff);

                    // Marquer l'alerte comme envoyée
                    $loan->setAlertSent(true);
                    $this->em->flush();

                    $io->success(sprintf('✉️  Email envoyé pour la clef #%s', $keyNumber));
                    $alertsSent++;
                } catch (\Exception $e) {
                    $io->error(sprintf(
                        '❌ Erreur lors de l\'envoi de l\'email pour la clef #%s: %s',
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
        if ($alertsSent > 0) {
            $io->success(sprintf('✅ %d alerte(s) envoyée(s) avec succès', $alertsSent));
        } else {
            $io->info('ℹ️  Aucune alerte à envoyer (tous les prêts < 1 heure)');
        }

        return Command::SUCCESS;
    }

    private function sendAlert(KeyLoan $loan, string $toEmail, float $hoursDiff): void
    {
        $key = $loan->getKeyEntity();
        $agent = $loan->getAgent();
        $borrower = $loan->getBorrowerName();
        $plateOrService = $loan->getPlateOrService();
        $loanedAt = $loan->getLoanedAt();

        $fromEmail = $_ENV['MAILER_FROM'] ?? 'noreply@twv.com';
        $fromName = $_ENV['MAILER_FROM_NAME'] ?? 'TWV Platform';

        // Calcul du temps écoulé formaté
        $hours = floor($hoursDiff);
        $minutes = round(($hoursDiff - $hours) * 60);
        $durationText = sprintf('%dh%02d', $hours, $minutes);

        $email = (new Email())
            ->from($fromEmail)
            ->to($toEmail)
            ->subject(sprintf('🔑 Alerte Prêt de Clef - Clef #%s - %s écoulé', $key->getNumber(), $durationText))
            ->html($this->buildEmailHtml($loan, $hoursDiff, $durationText))
            ->text($this->buildEmailText($loan, $hoursDiff, $durationText));

        $this->mailer->send($email);
    }

    private function buildEmailHtml(KeyLoan $loan, float $hoursDiff, string $durationText): string
    {
        $key = $loan->getKeyEntity();
        $agent = $loan->getAgent();
        $borrower = $loan->getBorrowerName();
        $plateOrService = $loan->getPlateOrService();
        $loanedAt = $loan->getLoanedAt();

        return sprintf(
            <<<HTML
            <!DOCTYPE html>
            <html lang="fr">
            <head>
                <meta charset="UTF-8">
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                    .header { background: linear-gradient(135deg, #667eea 0%%, #764ba2 100%%); color: white; padding: 30px; border-radius: 10px 10px 0 0; text-align: center; }
                    .header h1 { margin: 0; font-size: 24px; }
                    .content { background: #f9f9f9; padding: 30px; border: 1px solid #ddd; }
                    .alert-box { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                    .info-table { width: 100%%; border-collapse: collapse; margin: 20px 0; }
                    .info-table td { padding: 10px; border-bottom: 1px solid #ddd; }
                    .info-table td:first-child { font-weight: bold; width: 40%%; }
                    .footer { text-align: center; padding: 20px; font-size: 12px; color: #666; }
                    .badge { display: inline-block; padding: 5px 10px; background: #dc3545; color: white; border-radius: 4px; font-weight: bold; }
                </style>
            </head>
            <body>
                <div class="container">
                    <div class="header">
                        <h1>🔑 Alerte Prêt de Clef</h1>
                        <p style="margin: 10px 0 0 0; opacity: 0.9;">Prêt dépassant 1 heure</p>
                    </div>
                    <div class="content">
                        <div class="alert-box">
                            <strong>⚠️ ATTENTION</strong><br>
                            Un prêt de clef dépasse la durée d'1 heure et n'a pas été retourné.
                        </div>

                        <h2 style="color: #667eea;">Informations du Prêt</h2>
                        <table class="info-table">
                            <tr>
                                <td>🔑 Clef</td>
                                <td><strong>#%s</strong></td>
                            </tr>
                            <tr>
                                <td>📝 Description</td>
                                <td>%s</td>
                            </tr>
                            <tr>
                                <td>👤 Emprunteur</td>
                                <td><strong>%s</strong></td>
                            </tr>
                            <tr>
                                <td>🚗 Plaque / Service</td>
                                <td>%s</td>
                            </tr>
                            <tr>
                                <td>👮 Agent de prêt</td>
                                <td>%s %s</td>
                            </tr>
                            <tr>
                                <td>📅 Date/Heure de prêt</td>
                                <td>%s</td>
                            </tr>
                            <tr>
                                <td>⏱️ Durée écoulée</td>
                                <td><span class="badge">%s</span></td>
                            </tr>
                        </table>

                        <p style="margin-top: 30px; padding: 15px; background: #e8f4f8; border-left: 4px solid #17a2b8; border-radius: 4px;">
                            <strong>💡 Action recommandée :</strong><br>
                            Vérifiez le statut de ce prêt et contactez l'emprunteur si nécessaire.
                        </p>
                    </div>
                    <div class="footer">
                        <p>Email automatique envoyé par TWV Platform</p>
                        <p style="color: #999;">Cet email a été généré automatiquement par le système de gestion des clefs</p>
                    </div>
                </div>
            </body>
            </html>
            HTML,
            $key->getNumber(),
            $key->getDescription(),
            $borrower,
            $plateOrService,
            $agent->getPrenom(),
            $agent->getNom(),
            $loanedAt->format('d/m/Y à H:i'),
            $durationText
        );
    }

    private function buildEmailText(KeyLoan $loan, float $hoursDiff, string $durationText): string
    {
        $key = $loan->getKeyEntity();
        $agent = $loan->getAgent();
        $borrower = $loan->getBorrowerName();
        $plateOrService = $loan->getPlateOrService();
        $loanedAt = $loan->getLoanedAt();

        return sprintf(
            <<<TEXT
            🔑 ALERTE PRÊT DE CLEF - TWV Platform
            =====================================

            ⚠️ ATTENTION : Un prêt de clef dépasse la durée d'1 heure et n'a pas été retourné.

            INFORMATIONS DU PRÊT
            --------------------
            🔑 Clef             : #%s
            📝 Description      : %s
            👤 Emprunteur       : %s
            🚗 Plaque/Service   : %s
            👮 Agent de prêt    : %s %s
            📅 Date/Heure       : %s
            ⏱️  Durée écoulée    : %s

            💡 ACTION RECOMMANDÉE
            ---------------------
            Vérifiez le statut de ce prêt et contactez l'emprunteur si nécessaire.

            ---
            Email automatique envoyé par TWV Platform
            Cet email a été généré automatiquement par le système de gestion des clefs
            TEXT,
            $key->getNumber(),
            $key->getDescription(),
            $borrower,
            $plateOrService,
            $agent->getPrenom(),
            $agent->getNom(),
            $loanedAt->format('d/m/Y à H:i'),
            $durationText
        );
    }
}
