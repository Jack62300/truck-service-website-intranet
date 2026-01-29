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
        $excludedRoutes = ['app_login', 'app_logout', 'api_idle_logout', 'api_check_session', 'api_inactivity_alert'];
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
        $this->emailNotificationService->sendIdleLogoutEmail(
            $user->getId(),
            $user->getPrenom() . ' ' . $user->getNom(),
            $user->getEmail(),
            $user->getLastActivityAt(),
            self::IDLE_TIMEOUT_MINUTES
        );
    }
}
