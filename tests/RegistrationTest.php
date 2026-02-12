<?php

namespace App\Tests;

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;


class RegistrationTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        self::bootKernel();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        // Nettoyage de la table User avant chaque test
        $this->entityManager->createQuery('DELETE FROM App\Entity\User u')->execute();
    }

    public function testUserIsAddedToDatabase(): void
    {
        $passwordHasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $pseudo = 'Superpseudo';
        $email = 'test_'.uniqid().'@example.com'; // email unique
        $password = 'Password123!';

        $user = new User();
        $user->setPseudo($pseudo);
        $user->setEmail($email);

        $hashedPassword = $passwordHasher->hashPassword($user, $password);
        $user->setPassword($hashedPassword);


        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $savedUser = $this->entityManager
            ->getRepository(User::class)
            ->findOneBy(['email' => $email]);

        $this->assertNotNull($savedUser);
        $this->assertEquals($pseudo, $savedUser->getPseudo(), 'le pseudo e correspond pas');
        $this->assertEquals($email, $savedUser->getEmail(), 'le  mail ne correspond pas');
        $this->assertTrue($passwordHasher->isPasswordValid($savedUser, $password),'Le mot de passe n’est pas correct');
        $this->assertNotEquals($password, $savedUser->getPassword(), 'Le mot de passe est stocké en clair');

    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->entityManager->close();
    }
}
