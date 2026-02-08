<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class TwoFactorEnforcementSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private Security $security,
        private AuthorizationCheckerInterface $auth,
        private RouterInterface $router,
        private RequestStack $requestStack
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 10],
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

        if (!$this->auth->isGranted('ROLE_USER')) {
            return;
        }

        if ($this->auth->isGranted('IS_AUTHENTICATED_2FA_IN_PROGRESS')) {
            return;
        }

        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return;
        }

        if ($user->isTwoFactorRequired() && !$user->isGoogleAuthenticatorEnabled()) {
            $request = $event->getRequest();
            $route = (string) $request->attributes->get('_route');

            $allowedRoutes = [
                'app_profile',
                'app_profile_2fa_enable',
                'app_profile_2fa_disable',
                'app_logout',
            ];

            if (!in_array($route, $allowedRoutes, true)) {

                $session = $this->requestStack->getSession();
                if ($session !== null) {
                    $session->getFlashBag()->add(
                        'warning',
                        'Double authentification obligatoire : active-la dans ton profil.'
                    );
                }

                $event->setResponse(
                    new RedirectResponse(
                        $this->router->generate('app_profile')
                    )
                );
            }
        }
    }
}
