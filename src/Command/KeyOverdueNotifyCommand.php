<?php

namespace App\Command;

use App\Entity\Setting;
use App\Repository\KeyLoanRepository;
use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Command\LockableTrait;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[AsCommand(
    name: 'app:key:notify-overdue',
    description: 'Envoie un email si une clé n\'est pas restituée après X minutes.'
)]
class KeyOverdueNotifyCommand extends Command
{
    use LockableTrait;

    public function __construct(
        private readonly KeyLoanRepository $loanRepo,
        private readonly SettingRepository $settingRepo,
        private readonly EntityManagerInterface $em,
        private readonly MailerInterface $mailer,
        private readonly int $overdueMinutes = 60
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->lock()) {
            $output->writeln('Commande déjà en cours d\'exécution.');
            return Command::SUCCESS;
        }

        $to = $this->settingRepo->getValue('key_alert_email');
        if (!$to) {
            $output->writeln('<error>Setting "key_alert_email" introuvable. Ajoute-le en base.</error>');
            return Command::FAILURE;
        }

        $limit = (new \DateTimeImmutable())->modify(sprintf('-%d minutes', $this->overdueMinutes));
        $loans = $this->loanRepo->findOverdueNotAlerted($limit, 200);

        if (!$loans) {
            $output->writeln('Aucun prêt en retard.');
            return Command::SUCCESS;
        }

        foreach ($loans as $loan) {
            $key = $loan->getKeyEntity();
            $agent = $loan->getAgent();

            $subject = sprintf('ALERTE : clé %s non restituée', $key?->getNumber() ?? 'N/A');

            $body = sprintf(
                "Clé : %s — %s\nEmprunteur : %s (%s)\nPrêtée le : %s\nAgent : %s %s\n",
                $key?->getNumber() ?? 'N/A',
                $key?->getDescription() ?? '',
                $loan->getBorrowerName(),
                $loan->getPlateOrService(),
                $loan->getLoanedAt()->format('d/m/Y H:i'),
                $agent?->getPrenom() ?? '',
                $agent?->getNom() ?? ''
            );

            $this->mailer->send(
                (new Email())
                    ->to($to)
                    ->subject($subject)
                    ->text($body)
            );

            $loan->setAlertSent(true);
            $loan->setLastAlertAt(new \DateTimeImmutable());
        }

        $this->em->flush();

        $output->writeln(sprintf('Emails envoyés: %d', count($loans)));

        $this->release();
        return Command::SUCCESS;
    }
}
