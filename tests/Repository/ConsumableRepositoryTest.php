<?php

namespace App\Tests\Repository;

use App\Entity\Consumable;
use App\Repository\ConsumableRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Doctrine\ORM\EntityManagerInterface;

class ConsumableRepositoryTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private ConsumableRepository $repository;

    protected function setUp(): void
    {
        $kernel = self::bootKernel();
        $this->entityManager = $kernel->getContainer()
            ->get('doctrine')
            ->getManager();

        $this->repository = $this->entityManager->getRepository(Consumable::class);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }

    public function testFindActiveReturnsOnlyActiveConsumables(): void
    {
        $activeConsumables = $this->repository->findActive();

        foreach ($activeConsumables as $consumable) {
            $this->assertTrue($consumable->isActive());
        }
    }

    public function testFindLowStockReturnsLowStockItems(): void
    {
        $lowStockItems = $this->repository->findLowStock();

        foreach ($lowStockItems as $item) {
            $this->assertTrue($item->isLowStock());
        }
    }

    public function testGetGlobalStatsReturnsValidData(): void
    {
        $stats = $this->repository->getGlobalStats();

        $this->assertIsArray($stats);
        $this->assertArrayHasKey('total', $stats);
        $this->assertArrayHasKey('active', $stats);
        $this->assertArrayHasKey('lowStock', $stats);
        $this->assertArrayHasKey('totalValue', $stats);
    }

    public function testCanCreateAndPersistConsumable(): void
    {
        $consumable = new Consumable();
        $consumable->setName('Test Consumable');
        $consumable->setType('sac');
        $consumable->setUnit('kg');
        $consumable->setCurrentStock('100');
        $consumable->setInitialStock('100');
        $consumable->setAlertThreshold('20');
        $consumable->setIsActive(true);
        $consumable->setCreatedAt(new \DateTimeImmutable());

        $this->entityManager->persist($consumable);
        $this->entityManager->flush();

        $this->assertNotNull($consumable->getId());

        // Cleanup
        $this->entityManager->remove($consumable);
        $this->entityManager->flush();
    }
}
