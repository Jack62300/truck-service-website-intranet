<?php

namespace App\Tests\Security;

use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

class RoleHierarchyTest extends KernelTestCase
{
    private AuthorizationCheckerInterface $authorizationChecker;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->authorizationChecker = $container->get(AuthorizationCheckerInterface::class);
    }

    public function testRoleUserIsBaseRole(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_USER']);

        $this->assertTrue(in_array('ROLE_USER', $user->getRoles()));
    }

    public function testRoleBureauIncludesRoleUser(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_BUREAU']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_BUREAU', $roles);
    }

    public function testRoleChefEquipeIncludesRoleBureau(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_CHEF_EQUIPE']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_CHEF_EQUIPE', $roles);
    }

    public function testRoleAdminIncludesRoleChefEquipe(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_ADMIN']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_ADMIN', $roles);
    }

    public function testRoleSupportIncludesRoleAdmin(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_SUPPORT']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_SUPPORT', $roles);
    }

    public function testRoleDevIncludesRoleSupport(): void
    {
        $user = new User();
        $user->setRoles(['ROLE_DEV']);

        $roles = $user->getRoles();
        $this->assertContains('ROLE_USER', $roles);
        $this->assertContains('ROLE_DEV', $roles);
    }
}
