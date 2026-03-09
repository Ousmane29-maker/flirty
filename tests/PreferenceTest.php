<?php

namespace App\Tests;

use App\Entity\RegisteredUser;
use App\Entity\Preference;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\RouterInterface;

class PreferenceTest extends WebTestCase
{
    private \Symfony\Bundle\FrameworkBundle\KernelBrowser $client;
    private EntityManagerInterface $em;
    private RouterInterface $router;
    private UserPasswordHasherInterface $hasher;
    private ?RegisteredUser $createdUser = null;
    private ?Preference $createdPreference = null;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();

        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->router = $container->get(RouterInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);
    }

    protected function tearDown(): void
    {
        if ($this->createdUser) {
            // On supprime via DQL pour éviter les erreurs d'entité "detached"
            // après une requête HTTP (le kernel crée un nouvel EntityManager)
            $this->em->createQuery('DELETE FROM App\Entity\User u WHERE u.id = :id')
                ->setParameter('id', $this->createdUser->getId())
                ->execute();
        }

        $this->createdUser = null;
        $this->createdPreference = null;

        parent::tearDown();
        self::ensureKernelShutdown();
    }

    public function testPreferenceRedirectsToLoginWhenNotAuthenticated(): void
    {
        $preferenceUrl = $this->router->generate('app_preference');
        $loginUrl = $this->router->generate('app_login');

        $this->client->request('GET', $preferenceUrl);

        $this->assertResponseRedirects($loginUrl);
    }

    public function testPreferencePageLoadsForLoggedUser(): void
    {
        $user = $this->createUserWithPreference();
        $this->client->loginUser($user);

        $preferenceUrl = $this->router->generate('app_preference');

        $crawler = $this->client->request('GET', $preferenceUrl);

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('form')->count());
    }

    public function testPreferenceFormSubmitValidRedirectsAndShowsFlash(): void
    {
        $user = $this->createUserWithPreference();
        $this->client->loginUser($user);

        $preferenceUrl = $this->router->generate('app_preference');

        $crawler = $this->client->request('GET', $preferenceUrl);
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('form')->first()->form();
        $this->client->submit($form);

        $this->assertResponseRedirects($preferenceUrl);

        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        $this->assertSelectorTextContains(
            '.alert-success, .flash-success, body',
            'Vos préférences ont été mises à jour avec succès'
        );
    }

    private function createUserWithPreference(): RegisteredUser
    {
        $email = uniqid('pref_', true) . '@test.com';
        $pseudo = 'User' . uniqid();

        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($this->hasher->hashPassword($user, 'TestPassword123!'));
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('VALIDATED');

        $preference = new Preference();
        $preference->setUser($user);
        $user->setPreference($preference);

        $this->em->persist($user);
        $this->em->persist($preference);
        $this->em->flush();

        $this->createdUser = $user;
        $this->createdPreference = $preference;

        return $user;
    }
}
