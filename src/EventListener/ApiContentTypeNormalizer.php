<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Normalise le Content-Type des requêtes API en supprimant le charset.
 * Dart/Flutter envoie "application/json; charset=utf-8" ce qui peut
 * empêcher le JsonLoginAuthenticator de reconnaître la requête.
 */
class ApiContentTypeNormalizer implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::REQUEST => ['onKernelRequest', 256],
        ];
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $contentType = $request->headers->get('Content-Type', '');

        if (str_contains($contentType, 'application/json') && str_contains($contentType, ';')) {
            $request->headers->set('Content-Type', 'application/json');
        }
    }
}
