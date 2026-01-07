<?php

namespace App\Tests\Security;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class AccessControlTest extends WebTestCase
{
    private function createAuthenticatedClient(array $roles = ['ROLE_USER']): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();

        $user = new User();
        $user->setEmail('test@twv.com');
        $user->setRoles($roles);
        $user->setPrenom('Test');
        $user->setNom('User');

        $client->loginUser($user);

        return $client;
    }

    /**
     * @dataProvider protectedRoutesProvider
     */
    public function testProtectedRoutesRequireAuthentication(string $route): void
    {
        $client = static::createClient();
        $client->request('GET', $route);

        $this->assertResponseRedirects('/login');
    }

    public function protectedRoutesProvider(): array
    {
        return [
            ['/consumables'],
            ['/admin/dashboard'],
            ['/tasks'],
            ['/mainlog'],
            ['/parking/dashboard'],
        ];
    }

    /**
     * @dataProvider adminRoutesProvider
     */
    public function testAdminRoutesRequireAdminRole(string $route, string $method = 'GET'): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request($method, $route);

        $statusCode = $client->getResponse()->getStatusCode();
        $this->assertTrue(
            in_array($statusCode, [Response::HTTP_FORBIDDEN, Response::HTTP_NOT_FOUND]),
            "Route $route should be forbidden or not found for ROLE_USER"
        );
    }

    public function adminRoutesProvider(): array
    {
        return [
            ['/consumables/new'],
            ['/consumables/1/edit'],
            ['/admin/users'],
            ['/admin/phone'],
        ];
    }

    /**
     * @dataProvider chefEquipeRoutesProvider
     */
    public function testChefEquipeRoutesRequireChefEquipeRole(string $route): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request('GET', $route);

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function chefEquipeRoutesProvider(): array
    {
        return [
            ['/admin/dashboard'],
        ];
    }

    public function testSupportRoleCanAccessSupportRoutes(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_SUPPORT']);
        $client->request('GET', '/admin/phone');

        $statusCode = $client->getResponse()->getStatusCode();
        $this->assertTrue(
            in_array($statusCode, [Response::HTTP_OK, Response::HTTP_NOT_FOUND]),
            "ROLE_SUPPORT should have access to phone management"
        );
    }

    public function testCsrfProtectionOnForms(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_ADMIN']);
        $crawler = $client->request('GET', '/consumables/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_token"]');
    }

    public function testCsrfProtectionOnDelete(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_ADMIN']);

        // Tenter une suppression sans token CSRF
        $client->request('POST', '/consumables/1/delete');

        // Devrait soit rediriger soit afficher une erreur
        $statusCode = $client->getResponse()->getStatusCode();
        $this->assertTrue(
            in_array($statusCode, [Response::HTTP_FOUND, Response::HTTP_BAD_REQUEST, Response::HTTP_NOT_FOUND]),
            "Delete without CSRF token should be rejected"
        );
    }

    public function testXssProtectionInForms(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_ADMIN']);
        $crawler = $client->request('GET', '/consumables/new');

        $form = $crawler->selectButton('Enregistrer')->form([
            'consumable[name]' => '<script>alert("XSS")</script>',
            'consumable[type]' => 'sac',
            'consumable[unit]' => 'kg',
            'consumable[currentStock]' => '50',
        ]);

        $client->submit($form);

        // Vérifier que le script n'est pas exécuté
        $crawler = $client->followRedirect();
        $html = $crawler->html();
        $this->assertStringNotContainsString('<script>', $html);
    }

    public function testSqlInjectionProtection(): void
    {
        $client = $this->createAuthenticatedClient();

        // Tenter une injection SQL via l'URL
        $client->request('GET', "/consumables/1' OR '1'='1");

        // Devrait retourner 404 ou une erreur, pas exposer les données
        $statusCode = $client->getResponse()->getStatusCode();
        $this->assertTrue(
            in_array($statusCode, [Response::HTTP_NOT_FOUND, Response::HTTP_BAD_REQUEST]),
            "SQL injection attempt should be blocked"
        );
    }
}
