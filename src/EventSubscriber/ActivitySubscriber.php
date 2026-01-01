<?php

namespace App\EventSubscriber;

use App\Repository\SiteActivityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;

class ActivitySubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SiteActivityRepository $repository,
        private EntityManagerInterface $em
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

        $activity = $this->repository->getOrCreate();
        $activity->setLastActivityAt(new \DateTime());

        $this->em->flush();
    }
}
