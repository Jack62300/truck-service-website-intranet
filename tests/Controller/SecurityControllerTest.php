<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class SecurityControllerTest extends WebTestCase
{
    public function testLoginPageIsAccessible(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');
        $this->assertSelectorTextContains('h1', 'Connexion');
    }

    public function testLoginWithInvalidCredentials(): void
    {
        $client = static::createClient();
        $crawler = $client->request('GET', '/login');

        $this->assertResponseIsSuccessful();

        // Vérifier qu'un formulaire existe
        $this->assertSelectorExists('form');

        // Tester la soumission avec des credentials invalides
        $form = $crawler->filter('form')->form([
            '_username' => 'invalid@test.com',
            '_password' => 'wrongpassword',
        ]);

        $client->submit($form);

        // Après échec de login, on devrait être redirigé vers /login
        $this->assertResponseRedirects('/login');
    }

    public function testRedirectToLoginWhenNotAuthenticated(): void
    {
        $client = static::createClient();
        $client->request('GET', '/admin/dashboard');

        $this->assertResponseRedirects('/login');
    }

    public function testLogoutRedirectsToHome(): void
    {
        $client = static::createClient();
        $client->request('GET', '/logout');

        $this->assertResponseRedirects();
    }
}
