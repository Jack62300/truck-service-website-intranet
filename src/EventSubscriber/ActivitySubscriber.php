<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Repository\SiteActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class ActivitySubscriber implements EventSubscriberInterface
{
    private ?\DateTimeImmutable $lastUpdate = null;

    public function __construct(
        private SiteActivityRepository $repository,
        private EntityManagerInterface $em,
        private Security $security
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            RequestEvent::class => 'onRequest'
        ];
    }

    public function onRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $now = new \DateTimeImmutable();

        // Mise à jour de l'activité du site
        $activity = $this->repository->getOrCreate();
        $activity->setLastActivityAt(new \DateTime());

        // Mise à jour de l'activité de l'utilisateur connecté
        // Limité à une fois par minute pour éviter trop de requêtes DB
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $lastActivity = $user->getLastActivityAt();

            // Met à jour seulement si plus d'1 minute depuis la dernière mise à jour
            if ($lastActivity === null || $lastActivity->getTimestamp() < ($now->getTimestamp() - 60)) {
                $user->setLastActivityAt($now);
            }
        }

        $this->em->flush();
    }
}
