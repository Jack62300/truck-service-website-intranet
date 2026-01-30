<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class IdleLogoutSubscriber implements EventSubscriberInterface
{
    private const IDLE_TIMEOUT_MINUTES = 15;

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

        // Ne pas vérifier sur les requêtes AJAX (elles ne doivent pas déclencher un redirect)
        if ($request->isXmlHttpRequest() || $request->headers->get('Accept') === 'application/json') {
            return;
        }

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

        // Seuil serveur à 15 min (plus large que le JS à 10 min)
        // Le JS gère le modal + envoi email + logout à 10 min
        // Le serveur est un filet de sécurité si le JS n'a pas tourné
        if ($idleSeconds > self::IDLE_TIMEOUT_MINUTES * 60) {
            $session = $request->getSession();
            $session->invalidate();

            $loginUrl = $this->urlGenerator->generate('app_login', [
                'idle_logout' => 1
            ]);

            $event->setResponse(new RedirectResponse($loginUrl));
        }
    }
}
