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

        // Entrées : aucun update autorisé
        if ($entity instanceof MainLogEntry) {
            throw new \RuntimeException('Entrée de main courante immuable : modification interdite.');
        }

        // MainLog : seulement autoriser clôture (3 champs)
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
        // Empêcher suppression d’entrées ou de main courante via Doctrine
        // (la purge RGPD passera par suppression de MainLog entier : autorisée si tu lances la commande dédiée)
        // Ici, on bloque uniquement les suppressions "normales" en runtime applicatif.
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof MainLogEntry) {
                throw new \RuntimeException('Entrée de main courante immuable : suppression interdite.');
            }
            if ($entity instanceof MainLog) {
                // suppression main log interdite en runtime; la purge RGPD doit être un contexte batch/CLI dédié.
                // Si tu veux autoriser la purge CLI, on passera un flag (voir commande).
                throw new \RuntimeException('Main courante immuable : suppression interdite hors purge RGPD.');
            }
        }
    }
}
