<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\ActionLoggerService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Security;
use Symfony\Bundle\SecurityBundle\Security as NewSecurity;

class RequestLoggerSubscriber implements EventSubscriberInterface
{
    // Routes à logger automatiquement lors de la consultation
    private const ROUTES_TO_LOG = [
        'admin_incident_report_index' => 'Consultation de la liste des rapports incidents',
        'admin_users_index' => 'Consultation de la liste des utilisateurs',
        'admin_tasks_index' => 'Consultation de la liste des tâches',
        'admin_mainlog_index' => 'Consultation de la main courante',
        'admin_entry_log_index' => 'Consultation des entrées/sorties',
        'admin_key_index' => 'Consultation de la gestion des clés',
        'admin_phone_index' => 'Consultation des numéros de téléphone',
        'admin_controle_index' => 'Consultation des contrôles véhicules',
        'admin_action_log_index' => 'Consultation des logs système',
        'incident_report_new' => 'Accès au formulaire de rapport incident',
        'tasks_index' => 'Consultation des tâches agent',
        'mainlog_current' => 'Consultation de la main courante courante',
        'entry_log_index' => 'Consultation des entrées véhicules',
        'key_index' => 'Accès à la gestion des clés',
        'controle_index' => 'Accès au contrôle véhicule',
    ];

    public function __construct(
        private ActionLoggerService $actionLogger,
        private NewSecurity $security
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }

    public function onKernelController(ControllerEvent $event): void
    {
        // Ignorer les sous-requêtes
        if (!$event->isMainRequest()) {
            return;
        }

        $user = $this->security->getUser();

        // Seulement pour les utilisateurs connectés
        if (!$user instanceof User) {
            return;
        }

        $request = $event->getRequest();
        $routeName = $request->attributes->get('_route');

        // Vérifier si cette route doit être loggée
        if (isset(self::ROUTES_TO_LOG[$routeName])) {
            $description = self::ROUTES_TO_LOG[$routeName];

            // Ne logger que les GET pour éviter de dupliquer avec les POST
            if ($request->getMethod() === 'GET') {
                $this->actionLogger->log(
                    ActionLoggerService::ACTION_VIEW,
                    $description
                );
            }
        }

        // Logger les exports spécifiquement
        if (str_contains($routeName, 'export') || str_contains($routeName, 'download')) {
            $this->actionLogger->log(
                ActionLoggerService::ACTION_EXPORT,
                "Export/Téléchargement via {$routeName}"
            );
        }

        // Logger les uploads
        if ($request->files->count() > 0) {
            $fileCount = $request->files->count();
            $this->actionLogger->log(
                ActionLoggerService::ACTION_UPLOAD,
                "Upload de {$fileCount} fichier(s)"
            );
        }
    }
}
