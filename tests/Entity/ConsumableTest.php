<?php

namespace App\Tests\Entity;

use App\Entity\Consumable;
use PHPUnit\Framework\TestCase;

class ConsumableTest extends TestCase
{
    public function testConsumableCreation(): void
    {
        $consumable = new Consumable();
        $consumable->setName('Sel');
        $consumable->setType('sac');
        $consumable->setUnit('kg');
        $consumable->setCurrentStock('20');
        $consumable->setInitialStock('50');
        $consumable->setAlertThreshold('10');
        $consumable->setIsActive(true);

        $this->assertEquals('Sel', $consumable->getName());
        $this->assertEquals('sac', $consumable->getType());
        $this->assertEquals('kg', $consumable->getUnit());
        $this->assertEquals('20', $consumable->getCurrentStock());
        $this->assertEquals('50', $consumable->getInitialStock());
        $this->assertEquals('10', $consumable->getAlertThreshold());
        $this->assertTrue($consumable->isActive());
    }

    public function testIsLowStock(): void
    {
        $consumable = new Consumable();
        $consumable->setCurrentStock('5');
        $consumable->setAlertThreshold('10');

        $this->assertTrue($consumable->isLowStock());

        $consumable->setCurrentStock('15');
        $this->assertFalse($consumable->isLowStock());
    }

    public function testIsLowStockWithNullThreshold(): void
    {
        $consumable = new Consumable();
        $consumable->setCurrentStock('5');
        $consumable->setAlertThreshold(null);

        $this->assertFalse($consumable->isLowStock());
    }

    public function testGetStockPercentage(): void
    {
        $consumable = new Consumable();
        $consumable->setCurrentStock('25');
        $consumable->setInitialStock('100');

        $this->assertEquals(25.0, $consumable->getStockPercentage());
    }

    public function testGetStockPercentageWithNullInitialStock(): void
    {
        $consumable = new Consumable();
        $consumable->setCurrentStock('25');
        $consumable->setInitialStock(null);

        $this->assertNull($consumable->getStockPercentage());
    }

    public function testGetStockPercentageWithZeroInitialStock(): void
    {
        $consumable = new Consumable();
        $consumable->setCurrentStock('25');
        $consumable->setInitialStock('0');

        $this->assertNull($consumable->getStockPercentage());
    }

    public function testTimestamps(): void
    {
        $consumable = new Consumable();
        $now = new \DateTimeImmutable();

        $consumable->setCreatedAt($now);
        $consumable->setUpdatedAt($now);

        $this->assertEquals($now, $consumable->getCreatedAt());
        $this->assertEquals($now, $consumable->getUpdatedAt());
    }
}
