<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use App\Entity\User;

/**
 * Force tous les utilisateurs à activer la double authentification.
 * Redirige vers le profil tant que le 2FA n'est pas activé.
 */
class TwoFactorEnforcerSubscriber implements EventSubscriberInterface
{
    // Routes autorisées sans 2FA activé
    private const ALLOWED_ROUTES = [
        'app_profile',
        'app_profile_2fa_enable',
        'app_profile_2fa_disable',
        'app_logout',
        'app_login',
        '2fa_login',
        '2fa_login_check',
    ];

    // Préfixes de routes autorisés
    private const ALLOWED_PREFIXES = [
        '_wdt',
        '_profiler',
        '_error',
    ];

    public function __construct(
        private TokenStorageInterface $tokenStorage,
        private UrlGeneratorInterface $urlGenerator
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 0],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        if (str_starts_with($event->getRequest()->getPathInfo(), '/api/')) {
            return;
        }

        $token = $this->tokenStorage->getToken();
        if (!$token) {
            return;
        }

        $user = $token->getUser();
        if (!$user instanceof User) {
            return;
        }

        // Si le 2FA est déjà activé, ne rien faire
        if ($user->isGoogleAuthenticatorEnabled()) {
            return;
        }

        $request = $event->getRequest();
        $route = $request->attributes->get('_route');

        // Vérifier si la route est autorisée
        if ($this->isRouteAllowed($route)) {
            return;
        }

        // Rediriger vers le profil pour activer le 2FA
        $event->setResponse(new RedirectResponse(
            $this->urlGenerator->generate('app_profile')
        ));
    }

    private function isRouteAllowed(?string $route): bool
    {
        if ($route === null) {
            return true;
        }

        // Routes explicitement autorisées
        if (in_array($route, self::ALLOWED_ROUTES, true)) {
            return true;
        }

        // Préfixes autorisés (debug, profiler, etc.)
        foreach (self::ALLOWED_PREFIXES as $prefix) {
            if (str_starts_with($route, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
