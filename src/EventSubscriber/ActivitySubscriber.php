<?php

namespace App\EventSubscriber;

use App\Entity\User;
use App\Repository\SiteActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class ActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SiteActivityRepository $repository,
        private EntityManagerInterface $em,
        private Security $security,
        private CacheItemPoolInterface $cache,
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
            $item = $this->cache->getItem($cacheKey);

            if (!$item->isHit()) {
                $user->setLastActivityAt($now);
                $item->set(true);
                $item->expiresAfter(120);
                $this->cache->save($item);
            }
        }

        $this->em->flush();
    }
}
