<?php

namespace App\Tests\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class LoginTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();

        $this->client = static::createClient();
        $container = $this->client->getContainer();

        $this->em = $container->get(EntityManagerInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);

        // bettoyage base test
        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
    }

    private function markUserAsAllowedToLogin(User $user): void
    {

        if (method_exists($user, 'setIsVerified')) {
            $user->setIsVerified(true);
        }

        if (method_exists($user, 'setIsValidated')) {
            $user->setIsValidated(true);
        }
        if (method_exists($user, 'setIsApproved')) {
            $user->setIsApproved(true);
        }
        if (method_exists($user, 'setIsActive')) {
            $user->setIsActive(true);
        }
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = new User();
        $user->setPseudo('TestUser');
        $user->setEmail('login_test@example.com');
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

        $this->markUserAsAllowedToLogin($user);

        $this->em->persist($user);
        $this->em->flush();

        // acces page login
        $crawler = $this->client->request('GET', '/login');
        $this->assertResponseIsSuccessful();

        // soumission formulaire
        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => 'login_test@example.com',
            '_password' => 'Password123!',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/redirect');
        $this->client->followRedirect();

        if ($this->client->getResponse()->isRedirection()) {
            $this->assertResponseRedirects('/discover');
            $this->client->followRedirect();
        }

        $this->assertResponseIsSuccessful();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = new User();
        $user->setPseudo('TestUser2');
        $user->setEmail('login_fail@example.com');
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));

        $this->markUserAsAllowedToLogin($user);

        $this->em->persist($user);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/login');
        $this->assertResponseIsSuccessful();

        $form = $crawler->selectButton('Se connecter')->form([
            '_username' => 'login_fail@example.com',
            '_password' => 'WrongPassword',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/login');
        $crawler = $this->client->followRedirect();

        $this->assertSelectorExists('.alert-error');
        $this->assertSelectorTextContains('.alert-error strong', 'Erreur de connexion');
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
