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
    private EntityManagerInterface $em;
    private RouterInterface $router;
    private UserPasswordHasherInterface $hasher;
    private ?RegisteredUser $createdUser = null;
    private ?Preference $createdPreference = null;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $client = self::createClient();

        $container = self::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->router = $container->get(RouterInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);
    }

    protected function tearDown(): void
    {
        if ($this->createdUser) {
            $this->em->remove($this->createdUser);
        }

        if ($this->createdPreference) {
            $this->em->remove($this->createdPreference);
        }

        $this->em->flush();

        parent::tearDown();
        self::ensureKernelShutdown();
    }

    public function testPreferenceRedirectsToLoginWhenNotAuthenticated(): void
    {
        $client = self::createClient();

        $preferenceUrl = $this->router->generate('app_preference');
        $loginUrl = $this->router->generate('app_login');

        $client->request('GET', $preferenceUrl);

        $this->assertResponseRedirects($loginUrl);
    }

    public function testPreferencePageLoadsForLoggedUser(): void
    {
        $client = self::createClient();

        $user = $this->createUserWithPreference();
        $client->loginUser($user);

        $preferenceUrl = $this->router->generate('app_preference');

        $crawler = $client->request('GET', $preferenceUrl);

        $this->assertResponseIsSuccessful();
        $this->assertGreaterThan(0, $crawler->filter('form')->count());
    }

    public function testPreferenceFormSubmitValidRedirectsAndShowsFlash(): void
    {
        $client = self::createClient();

        $user = $this->createUserWithPreference();
        $client->loginUser($user);

        $preferenceUrl = $this->router->generate('app_preference');

        $crawler = $client->request('GET', $preferenceUrl);
        $this->assertResponseIsSuccessful();

        $form = $crawler->filter('form')->first()->form();
        $client->submit($form);

        $this->assertResponseRedirects($preferenceUrl);

        $client->followRedirect();
        $this->assertResponseIsSuccessful();

        $this->assertSelectorTextContains(
            '.alert-success, .flash-success, body',
            'Vos préférences ont été mises à jour avec succès'
        );
    }

    private function createUserWithPreference(): RegisteredUser
    {
        $email = uniqid('pref_', true) . '@test.com';

        $user = new RegisteredUser();

        if (method_exists($user, 'setEmail')) {
            $user->setEmail($email);
        }

        if (method_exists($user, 'setRoles')) {
            $user->setRoles(['ROLE_USER']);
        }

        if (method_exists($user, 'setPassword')) {
            $user->setPassword($this->hasher->hashPassword($user, 'TestPassword123!'));
        }

        $preference = null;

        if (method_exists($user, 'getPreference')) {
            $preference = $user->getPreference();
        }

        if (!$preference) {
            $preference = new Preference();

            if (method_exists($preference, 'setUser')) {
                $preference->setUser($user);
            }

            if (method_exists($user, 'setPreference')) {
                $user->setPreference($preference);
            }
        }

        $this->em->persist($preference);
        $this->em->persist($user);
        $this->em->flush();

        $this->createdUser = $user;
        $this->createdPreference = $preference;

        return $user;
    }
}
