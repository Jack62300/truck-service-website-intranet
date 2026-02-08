<?php

namespace App\EventListener;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;

class JWTAuthenticationSuccessListener
{
    public function __construct(
        private EntityManagerInterface $em,
    ) {}

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $user = $event->getUser();

        if (!$user instanceof User) {
            return;
        }

        // Mettre à jour les timestamps de connexion
        $now = new \DateTimeImmutable();
        $user->setLastLoginAt($now);
        $user->setLastActivityAt($now);
        $this->em->flush();

        // Ajouter les données user dans la réponse JSON (à côté du token)
        $data = $event->getData();
        $data['user'] = [
            'id' => $user->getId(),
            'email' => $user->getEmail(),
            'prenom' => $user->getPrenom(),
            'nom' => $user->getNom(),
            'matricule' => $user->getMatricule(),
            'roles' => $user->getRoles(),
            'permissions' => $user->getPermissions(),
        ];

        $event->setData($data);
    }
}
