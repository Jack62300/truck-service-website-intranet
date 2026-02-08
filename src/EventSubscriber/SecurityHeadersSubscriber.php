<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

class SecurityHeadersSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly string $appEnv
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::RESPONSE => 'onKernelResponse',
        ];
    }

    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $response = $event->getResponse();
        $contentType = $response->headers->get('Content-Type', '');

        // Skip CSP for non-HTML responses (JSON, PDF, images, etc.)
        $isHtmlResponse = str_contains($contentType, 'text/html') || empty($contentType);

        // Prevent clickjacking - page cannot be embedded in iframe
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');

        // Prevent MIME type sniffing
        $response->headers->set('X-Content-Type-Options', 'nosniff');

        // XSS Protection for legacy browsers
        $response->headers->set('X-XSS-Protection', '1; mode=block');

        // Referrer Policy - don't leak full URL to external sites
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Permissions Policy - disable unnecessary browser features
        // Allow camera for LAPI scanner, geolocation for rounds
        $response->headers->set('Permissions-Policy', 'geolocation=(self), microphone=(), camera=(self)');

        // Content Security Policy (CSP) - only for HTML responses
        if ($isHtmlResponse) {
            $csp = $this->buildContentSecurityPolicy();
            $response->headers->set('Content-Security-Policy', $csp);
        }

        // Only add HSTS in production (HTTPS required)
        if ($this->appEnv === 'prod') {
            // Force HTTPS for 1 year
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }
    }

    private function buildContentSecurityPolicy(): string
    {
        $directives = [
            // Default: only same origin
            "default-src 'self'",

            // Scripts: self + inline (Symfony/Twig) + eval (some libs) + CDNs
            "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://unpkg.com",

            // Styles: self + inline (Twig/CSS-in-JS) + CDNs + Google Fonts
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com https://unpkg.com",

            // Images: self + data URIs (base64) + blob (canvas) + common CDNs
            "img-src 'self' data: blob: https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://*.tile.openstreetmap.org",

            // Fonts: self + CDNs + Google Fonts
            "font-src 'self' data: https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.gstatic.com",

            // Connections (AJAX/WebSocket): self + Mercure
            "connect-src 'self' wss: https:",

            // Media (audio/video): self + blob
            "media-src 'self' blob:",

            // Workers: self + blob (Tesseract.js LAPI scanner) + CDN
            "worker-src 'self' blob: https://cdn.jsdelivr.net",

            // Objects (Flash, etc.): none
            "object-src 'none'",

            // Frames: self only (for potential iframes)
            "frame-src 'self'",

            // Frame ancestors: same as X-Frame-Options
            "frame-ancestors 'self'",

            // Form submissions: self only
            "form-action 'self'",

            // Base URI: self only (prevent base tag injection)
            "base-uri 'self'",

            // Upgrade insecure requests in production
            $this->appEnv === 'prod' ? "upgrade-insecure-requests" : "",
        ];

        // Filter empty values and join
        return implode('; ', array_filter($directives));
    }
}
