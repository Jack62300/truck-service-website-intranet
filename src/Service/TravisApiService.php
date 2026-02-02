<?php

namespace App\Service;

use App\Repository\SettingRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Setting;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class TravisApiService
{
    private const AUTH_URL = 'https://auth.yourtravis.com/realms/travis-road-services/protocol/openid-connect/token';
    private const API_BASE = 'https://api.travisroadservices.com';

    private ?string $accessToken = null;
    private ?int $tokenExpiresAt = null;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly SettingRepository $settingRepo,
        private readonly EntityManagerInterface $em,
    ) {}

    public function isConfigured(): bool
    {
        $clientId = $this->settingRepo->getValue('travis_client_id');
        $clientSecret = $this->settingRepo->getValue('travis_client_secret');

        return $clientId && $clientSecret;
    }

    private function authenticate(): string
    {
        if ($this->accessToken && $this->tokenExpiresAt && time() < $this->tokenExpiresAt - 30) {
            return $this->accessToken;
        }

        $clientId = $this->settingRepo->getValue('travis_client_id', '');
        $clientSecret = $this->settingRepo->getValue('travis_client_secret', '');
        $username = $this->settingRepo->getValue('travis_username', '');
        $password = $this->settingRepo->getValue('travis_password', '');

        $params = [
            'grant_type' => 'client_credentials',
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'scope' => 'openid',
        ];

        // Use password grant if username/password provided
        if ($username && $password) {
            $params['grant_type'] = 'password';
            $params['username'] = $username;
            $params['password'] = $password;
        }

        $response = $this->httpClient->request('POST', self::AUTH_URL, [
            'body' => $params,
        ]);

        $data = $response->toArray();

        $this->accessToken = $data['access_token'];
        $this->tokenExpiresAt = time() + ($data['expires_in'] ?? 300);

        return $this->accessToken;
    }

    private function apiGet(string $path, array $query = []): array
    {
        $token = $this->authenticate();

        $response = $this->httpClient->request('GET', self::API_BASE . $path, [
            'headers' => [
                'Authorization' => 'Bearer ' . $token,
                'Accept' => 'application/json',
            ],
            'query' => $query,
        ]);

        return $response->toArray();
    }

    /**
     * Get upcoming/planned bookings
     */
    public function getPlannedBookings(int $itemsPerPage = 20): array
    {
        return $this->apiGet('/v1/bookings', [
            'status' => 'planned',
            'itemsPerPage' => (string) $itemsPerPage,
            'page' => '1',
        ]);
    }

    /**
     * Get active bookings
     */
    public function getActiveBookings(int $itemsPerPage = 20): array
    {
        return $this->apiGet('/v1/bookings', [
            'status' => 'active',
            'itemsPerPage' => (string) $itemsPerPage,
            'page' => '1',
        ]);
    }

    /**
     * Get transactions for the current month
     */
    public function getMonthTransactions(): array
    {
        $firstDay = (new \DateTime('first day of this month'))->format('Y-m-d');
        $today = (new \DateTime())->format('Y-m-d');

        $all = [];
        $page = 1;

        do {
            $data = $this->apiGet('/v1/transactions', [
                'dateFrom' => $firstDay,
                'dateTo' => $today,
                'itemsPerPage' => '100',
                'page' => (string) $page,
            ]);

            $items = $data['hydra:member'] ?? $data['member'] ?? $data;
            if (!is_array($items) || empty($items)) {
                break;
            }

            $all = array_merge($all, $items);
            $page++;

            // Stop if we got less than a full page
            if (count($items) < 100) {
                break;
            }
        } while ($page <= 10); // Safety limit

        return $all;
    }

    /**
     * Build dashboard stats from transactions
     */
    public function getDashboardStats(): array
    {
        $transactions = $this->getMonthTransactions();

        $totalRevenue = 0.0;
        $paymentMethods = [];
        $serviceTypes = [];

        foreach ($transactions as $tx) {
            // Sum amounts
            $amount = (float) ($tx['totalAmount'] ?? $tx['amount'] ?? $tx['price'] ?? 0);
            $totalRevenue += $amount;

            // Count by payment method / fuel card
            $method = $tx['paymentMethod'] ?? $tx['fuelCardProvider'] ?? $tx['fuelCard']['provider'] ?? $tx['payment_method'] ?? 'Inconnu';
            if (is_array($method)) {
                $method = $method['name'] ?? $method['label'] ?? 'Inconnu';
            }
            $method = (string) $method;
            if (!$method || $method === '') {
                $method = 'Inconnu';
            }
            $paymentMethods[$method] = ($paymentMethods[$method] ?? 0) + 1;

            // Count by service type
            $service = $tx['service'] ?? $tx['serviceType'] ?? 'parking';
            if (is_array($service)) {
                $service = $service['name'] ?? 'parking';
            }
            $serviceTypes[(string) $service] = ($serviceTypes[(string) $service] ?? 0) + 1;
        }

        arsort($paymentMethods);
        arsort($serviceTypes);

        return [
            'transactionCount' => count($transactions),
            'totalRevenue' => $totalRevenue,
            'paymentMethods' => $paymentMethods,
            'serviceTypes' => $serviceTypes,
        ];
    }

    /**
     * Save a setting value
     */
    public function saveSetting(string $key, string $value): void
    {
        $setting = $this->settingRepo->find($key);
        if (!$setting) {
            $setting = new Setting();
            $setting->setName($key);
            $this->em->persist($setting);
        }
        $setting->setValue($value);
        $this->em->flush();
    }
}
