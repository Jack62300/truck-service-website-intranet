<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Contracts\Translation\LocaleAwareInterface;

class LocaleSubscriber implements EventSubscriberInterface
{
    private string $defaultLocale;
    private LocaleAwareInterface $translator;

    public function __construct(LocaleAwareInterface $translator, string $defaultLocale = 'fr')
    {
        $this->translator = $translator;
        $this->defaultLocale = $defaultLocale;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();

        if (!$event->isMainRequest()) {
            return;
        }

        // Récupérer la locale depuis la session
        $locale = $this->defaultLocale;

        if ($request->hasSession()) {
            $session = $request->getSession();
            if ($session->has('_locale')) {
                $locale = $session->get('_locale');
            }
        }

        // Appliquer la locale à la requête et au translator
        $request->setLocale($locale);
        $this->translator->setLocale($locale);
    }

    public static function getSubscribedEvents(): array
    {
        return [
            // Priorité 100: après SessionListener (128) mais bien avant tout le reste
            KernelEvents::REQUEST => [['onKernelRequest', 100]],
        ];
    }
}
