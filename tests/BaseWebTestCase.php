<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class BaseWebTestCase extends WebTestCase
{
    protected function createAuthenticatedClient(array $roles = ['ROLE_USER']): KernelBrowser
    {
        $client = static::createClient();

        // Get container services AFTER creating client
        $em = $client->getContainer()->get(EntityManagerInterface::class);
        $passwordHasher = $client->getContainer()->get(UserPasswordHasherInterface::class);

        // Check if user already exists
        $email = 'test-' . md5(implode(',', $roles)) . '@twv.com';
        $userRepo = $em->getRepository(User::class);
        $user = $userRepo->findOneBy(['email' => $email]);

        if (!$user) {
            // Create and persist a real user
            $user = new User();
            $user->setEmail($email);
            $user->setRoles($roles);
            $user->setPrenom('Test');
            $user->setNom('User');
            $user->setMatricule('TEST' . rand(1000, 9999));
            $user->setPassword($passwordHasher->hashPassword($user, 'testpass123'));

            $em->persist($user);
            $em->flush();
        }

        // Login with the persisted user
        $client->loginUser($user);

        return $client;
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }
}
