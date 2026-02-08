<?php

namespace App\EventListener;

use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTCreatedEvent;

class JWTCreatedListener
{
    public function onJWTCreated(JWTCreatedEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        $payload = $event->getData();
        $payload['id'] = $user->getId();
        $payload['email'] = $user->getEmail();
        $payload['prenom'] = $user->getPrenom();
        $payload['nom'] = $user->getNom();
        $payload['matricule'] = $user->getMatricule();
        $payload['roles'] = $user->getRoles();
        $payload['permissions'] = $user->getPermissions();

        $event->setData($payload);
    }
}
