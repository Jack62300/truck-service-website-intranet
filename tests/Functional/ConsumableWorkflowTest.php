<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Entity\Consumable;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Doctrine\ORM\EntityManagerInterface;

class ConsumableWorkflowTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()
            ->get('doctrine')
            ->getManager();
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }

    private function createAuthenticatedClient(array $roles = ['ROLE_ADMIN']): \Symfony\Bundle\FrameworkBundle\KernelBrowser
    {
        $client = static::createClient();

        $user = new User();
        $user->setEmail('admin@twv.com');
        $user->setRoles($roles);
        $user->setPrenom('Admin');
        $user->setNom('Test');

        $client->loginUser($user);

        return $client;
    }

    public function testCompleteConsumableWorkflow(): void
    {
        $client = $this->createAuthenticatedClient();

        // 1. Accéder à la page d'index
        $crawler = $client->request('GET', '/consumables');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Gestion des Consommables');

        // 2. Cliquer sur "Nouveau consommable"
        $crawler = $client->request('GET', '/consumables/new');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('form');

        // 3. Remplir le formulaire
        $form = $crawler->selectButton('Enregistrer')->form([
            'consumable[name]' => 'Test Sel',
            'consumable[type]' => 'sac',
            'consumable[unit]' => 'kg',
            'consumable[currentStock]' => '50',
            'consumable[initialStock]' => '100',
            'consumable[alertThreshold]' => '20',
        ]);

        $client->submit($form);
        $this->assertResponseRedirects('/consumables');

        // 4. Suivre la redirection
        $crawler = $client->followRedirect();
        $this->assertSelectorExists('.alert-success');

        // 5. Trouver le consommable créé et tester l'utilisation
        $consumable = $this->entityManager->getRepository(Consumable::class)
            ->findOneBy(['name' => 'Test Sel']);

        if ($consumable) {
            // Test de la page de détail
            $crawler = $client->request('GET', '/consumables/' . $consumable->getId());
            $this->assertResponseIsSuccessful();

            // Test de l'utilisation
            $crawler = $client->request('GET', '/consumables/' . $consumable->getId() . '/usage');
            $this->assertResponseIsSuccessful();

            // Cleanup
            $this->entityManager->remove($consumable);
            $this->entityManager->flush();
        }
    }

    public function testExportPdfWorkflow(): void
    {
        $client = $this->createAuthenticatedClient();

        $client->request('GET', '/consumables/export/pdf');

        $this->assertResponseIsSuccessful();
        $this->assertEquals('application/pdf', $client->getResponse()->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $client->getResponse()->headers->get('Content-Disposition'));
    }

    public function testLowStockAlertIsDisplayed(): void
    {
        $client = $this->createAuthenticatedClient();

        // Créer un consommable avec stock bas
        $consumable = new Consumable();
        $consumable->setName('Test Low Stock');
        $consumable->setType('sac');
        $consumable->setUnit('kg');
        $consumable->setCurrentStock('5');
        $consumable->setInitialStock('100');
        $consumable->setAlertThreshold('10');
        $consumable->setIsActive(true);
        $consumable->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($consumable);
        $this->entityManager->flush();

        $crawler = $client->request('GET', '/consumables');
        $this->assertResponseIsSuccessful();

        // Vérifier la présence de l'alerte
        $this->assertSelectorExists('.consumable-card-warning');

        // Cleanup
        $this->entityManager->remove($consumable);
        $this->entityManager->flush();
    }
}
