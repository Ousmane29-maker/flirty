<?php

namespace App\Tests\Security;

use App\Entity\RegisteredUser;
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

        // Nettoyage base test + reset du cache Doctrine
        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
        $this->em->clear();
    }

    private function markUserAsAllowedToLogin(RegisteredUser $user): void
    {
        // Le UserChecker vérifie uniquement isVerified()
        $user->setIsVerified(true);
    }

    public function test_user_can_login_with_valid_credentials(): void
    {
        $user = new RegisteredUser();
        $user->setPseudo('TestUser');
        $user->setEmail('login_test@example.com');
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
        $user->setStatus('VALIDATED');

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

        // Symfony redirige après login (vers la page par défaut ou la précédente)
        $this->assertTrue(
            $this->client->getResponse()->isRedirection(),
            'La réponse doit être une redirection après un login réussi'
        );
        $this->client->followRedirect();

        // Si une nouvelle redirection a lieu (ex: vers /discover), on la suit
        if ($this->client->getResponse()->isRedirection()) {
            $this->client->followRedirect();
        }

        $this->assertResponseIsSuccessful();
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = new RegisteredUser();
        $user->setPseudo('TestUser2');
        $user->setEmail('login_fail@example.com');
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
        $user->setStatus('VALIDATED');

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
