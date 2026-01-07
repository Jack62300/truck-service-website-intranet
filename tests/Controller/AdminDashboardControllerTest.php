<?php

namespace App\Tests\Controller;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class AdminDashboardControllerTest extends WebTestCase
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

    public function testDashboardRequiresAuthentication(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/dashboard');

        $this->assertResponseRedirects('/login');
    }

    public function testDashboardRequiresChefEquipeRole(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $client->request('GET', '/admin/dashboard');

        $this->assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testDashboardIsAccessibleForChefEquipe(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_CHEF_EQUIPE']);
        $client->request('GET', '/admin/dashboard');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Tableau de bord administrateur');
    }

    public function testDashboardDisplaysStatistics(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_CHEF_EQUIPE']);
        $client->request('GET', '/admin/dashboard');

        $this->assertSelectorExists('.stat-card');
        $this->assertSelectorExists('.stat-value');
    }

    public function testDashboardDisplaysAdminMenu(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_CHEF_EQUIPE']);
        $client->request('GET', '/admin/dashboard');

        $this->assertSelectorTextContains('.menu-title', 'Administration');
        $this->assertSelectorExists('.admin-menu-btn');
    }

    public function testDashboardDisplaysConnectedUsers(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_CHEF_EQUIPE']);
        $client->request('GET', '/admin/dashboard');

        $this->assertSelectorExists('.users-section');
        $this->assertSelectorTextContains('.sidebar-title', 'Utilisateurs en ligne');
    }
}
