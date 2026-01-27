<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\EmailNotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class IdleLogoutSubscriber implements EventSubscriberInterface
{
    private const IDLE_TIMEOUT_MINUTES = 10;

    public function __construct(
        private Security $security,
        private EntityManagerInterface $em,
        private UrlGeneratorInterface $urlGenerator,
        private EmailNotificationService $emailNotificationService
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => ['onRequest', 10] // Priorité plus haute que ActivitySubscriber
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        // Ignorer les routes de login/logout et les routes API d'inactivité
        $route = $request->attributes->get('_route');
        $excludedRoutes = ['app_login', 'app_logout', 'api_idle_logout', 'api_check_session'];
        if (in_array($route, $excludedRoutes)) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        $lastActivity = $user->getLastActivityAt();
        if ($lastActivity === null) {
            return;
        }

        $now = new \DateTimeImmutable();
        $idleSeconds = $now->getTimestamp() - $lastActivity->getTimestamp();
        $idleThresholdSeconds = self::IDLE_TIMEOUT_MINUTES * 60;

        if ($idleSeconds > $idleThresholdSeconds) {
            // Envoyer l'email de notification
            $this->sendIdleLogoutEmail($user);

            // Invalider la session
            $session = $request->getSession();
            $session->invalidate();

            // Rediriger vers la page de login avec un message
            $loginUrl = $this->urlGenerator->generate('app_login', [
                'idle_logout' => 1
            ]);

            $event->setResponse(new RedirectResponse($loginUrl));
        }
    }

    private function sendIdleLogoutEmail(User $user): void
    {
        $subject = "Déconnexion pour inactivité - {$user->getPrenom()} {$user->getNom()}";

        $body = "Bonjour,\n\n" .
            "L'utilisateur suivant a été déconnecté automatiquement pour inactivité (plus de " . self::IDLE_TIMEOUT_MINUTES . " minutes) :\n\n" .
            "Nom: {$user->getPrenom()} {$user->getNom()}\n" .
            "Email: {$user->getEmail()}\n" .
            "Dernière activité: {$user->getLastActivityAt()->format('d/m/Y à H:i:s')}\n" .
            "Date de déconnexion: " . (new \DateTime())->format('d/m/Y à H:i:s') . "\n\n" .
            "Cordialement,\nTWV Security";

        $this->emailNotificationService->sendNotification(
            'deconnexion_inactivite',
            $subject,
            $body,
            [],
            [
                'user_id' => $user->getId(),
                'user_email' => $user->getEmail(),
                'last_activity' => $user->getLastActivityAt()->format('Y-m-d H:i:s')
            ]
        );
    }
}
