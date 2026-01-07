<?php

namespace App\EventSubscriber;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;
use Symfony\Component\Security\Http\SecurityEvents;

final class LoginSubscriber implements EventSubscriberInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public static function getSubscribedEvents(): array
    {
        return [
            SecurityEvents::INTERACTIVE_LOGIN => 'onInteractiveLogin',
        ];
    }

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();
        if (!$user instanceof User) {
            return;
        }

        $now = new \DateTimeImmutable();

        // 🔒 Règle métier : activation obligatoire du 2FA après la première connexion
        // Une fois ce flag activé, il reste permanent (twoFactorRequired = true à vie)
        // L'utilisateur ne pourra plus désactiver son 2FA lui-même
        // Seul un admin peut réinitialiser via la route admin_users_reset_2fa
        if (!$user->isTwoFactorRequired()) {
            $user->setTwoFactorRequired(true);
        }

        $user->setLastLoginAt($now);

        $this->em->flush();
    }
}
