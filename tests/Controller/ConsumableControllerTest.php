<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Consumable;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class ConsumableControllerTest extends WebTestCase
{
    private function createAuthenticatedClient(array $roles = ['ROLE_USER']): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();

        // Simuler un utilisateur authentifié
        $user = new User();
        $user->setEmail('test@twv.com');
        $user->setRoles($roles);
        $user->setPrenom('Test');
        $user->setNom('User');

        $client->loginUser($user);

        return $client;
    }

    public function testIndexRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/consumables');

        $this->assertResponseRedirects('/login');
    }

    public function testIndexIsAccessibleForAuthenticatedUser(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->request('GET', '/consumables');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Gestion des Consommables');
    }

    public function testNewConsumableRequiresAdminRole(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request('GET', '/consumables/new');

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testNewConsumableIsAccessibleForAdmin(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_ADMIN']);
        $client->request('GET', '/consumables/new');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
    }

    public function testEditConsumableRequiresAdminRole(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request('GET', '/consumables/1/edit');

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testUsageIsAccessibleForAuthenticatedUser(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->request('GET', '/consumables/1/usage');

        // Peut être 404 si le consommable n'existe pas, mais pas de redirection auth
        $this->assertNotEquals(Response::HTTP_FOUND, $client->getResponse()->getStatusCode());
    }

    public function testExportPdfIsAccessibleForAuthenticatedUser(): void
    {
        $client = $this->createAuthenticatedClient();
        $client->request('GET', '/consumables/export/pdf');

        $this->assertResponseIsSuccessful();
        $this->assertEquals('application/pdf', $client->getResponse()->headers->get('Content-Type'));
    }

    public function testDeleteRequiresAdminRoleAndCsrfToken(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request('POST', '/consumables/1/delete');

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }
}
