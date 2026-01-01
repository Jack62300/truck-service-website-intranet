<?php

namespace App\EventSubscriber;

use App\Entity\MainLog;
use App\Entity\MainLogEntry;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Event\OnFlushEventArgs;

class MainLogImmutabilitySubscriber implements EventSubscriber
{
    public function getSubscribedEvents(): array
    {
        return [Events::preUpdate, Events::onFlush];
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if ($entity instanceof MainLogEntry) {
            throw new \RuntimeException('Entrée de main courante immuable : modification interdite.');
        }

        if ($entity instanceof MainLog) {
            $changes = array_keys($args->getEntityChangeSet());
            $allowed = ['isClosed', 'closedAt', 'closedBy'];

            foreach ($changes as $field) {
                if (!in_array($field, $allowed, true)) {
                    throw new \RuntimeException('Main courante immuable : modification interdite (hors clôture).');
                }
            }
        }
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof MainLogEntry) {
                throw new \RuntimeException('Entrée de main courante immuable : suppression interdite.');
            }
            if ($entity instanceof MainLog) {
                throw new \RuntimeException('Main courante immuable : suppression interdite hors purge RGPD.');
            }
        }
    }
}
