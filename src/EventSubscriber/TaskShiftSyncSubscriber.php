<?php

namespace App\EventSubscriber;

use App\Entity\Tasks;
use App\Service\ShiftResolver;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;

class TaskShiftSyncSubscriber implements EventSubscriber
{
    public function __construct(private ShiftResolver $resolver) {}

    public function getSubscribedEvents(): array
    {
        return [Events::prePersist, Events::preUpdate];
    }

    public function prePersist(LifecycleEventArgs $args): void
    {
        $this->sync($args);
    }

    public function preUpdate(LifecycleEventArgs $args): void
    {
        $this->sync($args);
    }

    private function sync(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Task) return;

        $entity->setShift($this->resolver->resolveShift($entity->getScheduledAt()));
    }
}
