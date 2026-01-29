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

        $langMap = [
            'be' => 'be',
            'en' => 'en',
            'es' => 'es',
            'ru' => 'ru',
            'pl' => 'pl',
        ];

        $source = $langMap[$sourceLang] ?? $sourceLang;

        // Essayer Google Translate (client=dict-chrome-ex)
        $translated = $this->tryGoogleTranslate($text, $source);
        if ($translated !== null) {
            return $translated;
        }

        // Fallback: MyMemory API
        $translated = $this->tryMyMemory($text, $source);
        if ($translated !== null) {
            return $translated;
        }

        // Fallback: texte original avec préfixe langue
        $this->logger->warning("Translation failed for all providers, returning original text [{$source}]");
        return "[{$source}] " . $text;
    }

    private function tryGoogleTranslate(string $text, string $source): ?string
    {
        try {
            $response = $this->httpClient->request('GET', 'https://translate.googleapis.com/translate_a/single', [
                'query' => [
                    'client' => 'dict-chrome-ex',
                    'sl' => $source,
                    'tl' => 'fr',
                    'dt' => 't',
                    'q' => $text,
                ],
                'timeout' => 5,
                'headers' => [
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                ],
            ]);

            $statusCode = $response->getStatusCode();
            if ($statusCode !== 200) {
                $this->logger->warning("Google Translate returned HTTP {$statusCode}");
                return null;
            }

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
            $this->logger->warning('Google Translate failed: ' . $e->getMessage());
        }

        return null;
    }

    private function tryMyMemory(string $text, string $source): ?string
    {
        try {
            $response = $this->httpClient->request('GET', 'https://api.mymemory.translated.net/get', [
                'query' => [
                    'q' => mb_substr($text, 0, 500),
                    'langpair' => $source . '|fr',
                ],
                'timeout' => 5,
            ]);

            $data = $response->toArray(false);

            if (isset($data['responseStatus']) && $data['responseStatus'] == 200
                && isset($data['responseData']['translatedText'])) {
                $translated = $data['responseData']['translatedText'];
                if ($translated !== '' && strtolower($translated) !== strtolower($text)) {
                    return $translated;
                }
            }
        } catch (\Exception $e) {
            $this->logger->warning('MyMemory Translate failed: ' . $e->getMessage());
        }

        return null;
    }
}
