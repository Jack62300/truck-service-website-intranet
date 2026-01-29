<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TranslationService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {}

    public function translateToFrench(string $text, string $sourceLang): ?string
    {
        if ($sourceLang === 'fr' || trim($text) === '') {
            return $text;
        }

        // Map 'be' (Belarusian) to Google Translate code
        $langMap = [
            'be' => 'be',
            'en' => 'en',
            'es' => 'es',
            'ru' => 'ru',
            'pl' => 'pl',
        ];

        $source = $langMap[$sourceLang] ?? $sourceLang;

        try {
            $response = $this->httpClient->request('GET', 'https://translate.googleapis.com/translate_a/single', [
                'query' => [
                    'client' => 'gtx',
                    'sl' => $source,
                    'tl' => 'fr',
                    'dt' => 't',
                    'q' => $text,
                ],
                'timeout' => 5,
            ]);

            $data = $response->toArray(false);

            if (isset($data[0]) && is_array($data[0])) {
                $translated = '';
                foreach ($data[0] as $segment) {
                    if (isset($segment[0])) {
                        $translated .= $segment[0];
                    }
                }
                if ($translated !== '') {
                    return $translated;
                }
            }
        } catch (\Exception $e) {
            $this->logger->warning('Translation failed: ' . $e->getMessage());
        }

        // Fallback: return original text
        return $text;
    }
}
