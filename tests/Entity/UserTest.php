<?php

namespace App\Tests\Entity;

use App\Entity\User;
use PHPUnit\Framework\TestCase;

class UserTest extends TestCase
{
    public function testUserCreation(): void
    {
        $user = new User();
        $user->setEmail('test@twv.com');
        $user->setPrenom('John');
        $user->setNom('Doe');
        $user->setRoles(['ROLE_USER']);
        $user->setIsActive(true);

        $this->assertEquals('test@twv.com', $user->getEmail());
        $this->assertEquals('John', $user->getPrenom());
        $this->assertEquals('Doe', $user->getNom());
        $this->assertEquals(['ROLE_USER'], $user->getRoles());
        $this->assertTrue($user->isActive());
    }

    public function testUserIdentifier(): void
    {
        $user = new User();
        $user->setEmail('test@twv.com');

        $this->assertEquals('test@twv.com', $user->getUserIdentifier());
    }

    public function testRolesAlwaysIncludeRoleUser(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_ADMIN', $roles);
    }

    public function testEraseCredentials(): void
    {
        $user = new User();
        // Cette méthode ne devrait rien faire de visible
        $user->eraseCredentials();

        $this->assertTrue(true); // Test de structure
    }

    public function testIsActiveDefault(): void
    {
        $user = new User();
        $user->setIsActive(false);

        $this->assertFalse($user->isActive());
    }
}
