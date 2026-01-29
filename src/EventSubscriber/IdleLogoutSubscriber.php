<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class IdleLogoutSubscriber implements EventSubscriberInterface
{
    private const IDLE_TIMEOUT_MINUTES = 10;

    public function __construct(
        private Security $security,
        private UrlGeneratorInterface $urlGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => ['onRequest', 10]
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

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
            // Pour les requêtes AJAX, renvoyer un 401 sans tuer la session
            // (le JS gère le logout et l'envoi d'email)
            if ($request->isXmlHttpRequest()) {
                $event->setResponse(new JsonResponse(['idle' => true], 401));
                return;
            }

            // Pour les requêtes classiques (navigation directe), invalider la session
            $session = $request->getSession();
            $session->invalidate();

            $loginUrl = $this->urlGenerator->generate('app_login', [
                'idle_logout' => 1
            ]);

            $event->setResponse(new RedirectResponse($loginUrl));
        }
    }
}
