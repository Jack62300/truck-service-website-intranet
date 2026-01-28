<?php

namespace App\Command;

use App\Repository\EmailContactRepository;
use App\Service\EmailNotificationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:test-incident-email',
    description: 'Test l\'envoi d\'email pour les incidents',
)]
class TestIncidentEmailCommand extends Command
{
    public function __construct(
        private EmailContactRepository $contactRepo,
        private EmailNotificationService $emailService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Test d\'envoi d\'email pour incidents');

        // 1. Vérifier les contacts de type 'incidents'
        $io->section('Contacts configurés pour le type "incidents"');

        $allContacts = $this->contactRepo->findBy(['type' => 'incidents']);
        $activeContacts = $this->contactRepo->findActiveByType('incidents');

        if (empty($allContacts)) {
            $io->error('Aucun contact trouvé avec le type "incidents"');
            $io->note('Ajoutez un contact dans Admin > Contacts Email avec le type "Incidents"');
            return Command::FAILURE;
        }

        $io->text("Contacts totaux: " . count($allContacts));
        $io->text("Contacts actifs: " . count($activeContacts));

        foreach ($allContacts as $contact) {
            $status = $contact->isActive() ? '✓ Actif' : '✗ Inactif';
            $io->text("  - [{$status}] {$contact->getEmail()} ({$contact->getName()})");
        }

        if (empty($activeContacts)) {
            $io->error('Aucun contact ACTIF trouvé pour le type "incidents"');
            $io->note('Activez au moins un contact dans Admin > Contacts Email');
            return Command::FAILURE;
        }

        // 2. Tester l'envoi d'email
        $io->section('Test d\'envoi d\'email');

        $io->text('Envoi d\'un email de test...');

        try {
            $result = $this->emailService->sendIncidentEmail(
                0, // ID de test
                'Site de test',
                'Test',
                'Ceci est un email de test envoyé depuis la commande app:test-incident-email'
            );

            if ($result) {
                $io->success('Email mis en file d\'attente avec succès!');
                $io->note([
                    'L\'email sera envoyé par le worker Messenger.',
                    'Vérifiez que le worker est en cours d\'exécution:',
                    '  php bin/console messenger:consume async -vv',
                ]);
                return Command::SUCCESS;
            } else {
                $io->error('Échec: sendIncidentEmail a retourné false');
                return Command::FAILURE;
            }
        } catch (\Exception $e) {
            $io->error('Exception: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
