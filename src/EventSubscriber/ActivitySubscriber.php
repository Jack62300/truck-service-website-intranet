<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Repository\SiteActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

class ActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SiteActivityRepository $repository,
        private EntityManagerInterface $em,
        private Security $security,
        private CacheInterface $cache,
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
        // Redis cache empêche les écritures DB trop fréquentes (1 écriture toutes les 2 min max)
        $user = $this->security->getUser();
        if ($user instanceof User) {
            $cacheKey = 'user_activity_' . $user->getId();
            $needsUpdate = false;

            $this->cache->get($cacheKey, function (ItemInterface $item) use (&$needsUpdate) {
                $item->expiresAfter(120);
                $needsUpdate = true;
                return true;
            });

            if ($needsUpdate) {
                $user->setLastActivityAt($now);
            }
        }

        $this->em->flush();
    }
}
