<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Service\ActionLoggerService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\Event\LogoutEvent;

class LoginLoggerSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private ActionLoggerService $actionLogger
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            InteractiveLoginEvent::class => 'onLogin',
            LogoutEvent::class => 'onLogout',
        ];
    }

    public function onLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();

        if ($user instanceof User) {
            $this->actionLogger->logLogin($user);
        }
    }

    public function onLogout(LogoutEvent $event): void
    {
        $this->actionLogger->logLogout();
    }
}
