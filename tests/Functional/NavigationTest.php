<?php

namespace App\Tests\Functional;

use App\Tests\BaseWebTestCase;

class NavigationTest extends BaseWebTestCase
{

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
