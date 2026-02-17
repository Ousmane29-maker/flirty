<?php

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

class ResetPasswordTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;
    private ResetPasswordHelperInterface $resetHelper;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);
        $this->resetHelper = $container->get(ResetPasswordHelperInterface::class);
    }

    public function testGenerateResetToken(): void
    {
        $user = $this->createUser('alice@test.com', 'OldPassword123!');
        $this->em->flush();

        $resetToken = $this->resetHelper->generateResetToken($user);

        $this->assertNotNull($resetToken);
        $this->assertNotEmpty($resetToken->getToken());
    }

    public function testTokenFetchUser(): void
    {
        $user = $this->createUser('bob@test.com', 'OldPassword123!');
        $this->em->flush();

        $resetToken = $this->resetHelper->generateResetToken($user);

        $fetchedUser = $this->resetHelper->validateTokenAndFetchUser(
            $resetToken->getToken()
        );

        $this->assertEquals($user->getId(), $fetchedUser->getId());
    }

    public function testResetPasswordChangesUserPassword(): void
    {
        $user = $this->createUser('charlie@test.com', 'OldPassword123!');
        $this->em->flush();

        $resetToken = $this->resetHelper->generateResetToken($user);

        // 模拟 controller 逻辑
        $fetchedUser = $this->resetHelper->validateTokenAndFetchUser(
            $resetToken->getToken()
        );

        $newPassword = 'NewPassword123!';

        $fetchedUser->setPassword(
            $this->hasher->hashPassword($fetchedUser, $newPassword)
        );

        $this->resetHelper->removeResetRequest($resetToken->getToken());

        $this->em->flush();

        $this->assertTrue(
            $this->hasher->isPasswordValid($fetchedUser, $newPassword)
        );
    }

    public function testInvalidTokenThrowsException(): void
    {
        $this->expectException(\Exception::class);

        $this->resetHelper->validateTokenAndFetchUser('INVALID_TOKEN');
    }

    private function createUser(string $email, string $plainPassword): User
    {
        $user = new User();

        $user->setEmail($email);
        $user->setPassword(
            $this->hasher->hashPassword($user, $plainPassword)
        );

        if (method_exists($user, 'setPseudo')) {
            $user->setPseudo(explode('@', $email)[0]);
        }

        if (method_exists($user, 'setRoles')) {
            $user->setRoles(['ROLE_USER']);
        }

        $this->em->persist($user);

        return $user;
    }
}
