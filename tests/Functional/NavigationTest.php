<?php

namespace App\Tests\Functional;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class NavigationTest extends WebTestCase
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

    public function testHomepageRedirectsToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/');

        $this->assertResponseRedirects('/login');
    }

    public function testNavbarContainsMainMenus(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        // Vérifier la présence des menus principaux
        $this->assertSelectorExists('.navbar');
        $this->assertSelectorExists('.nav-link');
    }

    public function testActionRapideMenuIsVisible(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorTextContains('.nav-link', 'Action Rapide');
    }

    public function testRepertoireMenuIsVisible(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorTextContains('.nav-link', 'Répertoire');
    }

    public function testControleMenuIsVisible(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorTextContains('.nav-link', 'Contrôle');
    }

    public function testOutilsMenuIsVisible(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorTextContains('.nav-link', 'Outils');
    }

    public function testAdminDashboardLinkOnlyForChefEquipe(): void
    {
        $client = $this->createAuthenticatedClient(['ROLE_USER']);
        $crawler = $client->request('GET', '/');

        $this->assertSelectorNotExists('a[href="/admin/dashboard"]');

        $client = $this->createAuthenticatedClient(['ROLE_CHEF_EQUIPE']);
        $crawler = $client->request('GET', '/');

        $this->assertSelectorExists('a[href*="admin"]');
    }

    public function testUserProfileDropdownIsVisible(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorExists('.dropdown-toggle.d-flex');
        $this->assertSelectorTextContains('.dropdown-toggle', 'Test');
    }

    public function testLogoutLinkIsPresent(): void
    {
        $client = $this->createAuthenticatedClient();
        $crawler = $client->request('GET', '/');

        $this->assertSelectorExists('a[href*="logout"]');
    }
}
