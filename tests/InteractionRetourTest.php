<?php

namespace App\Tests\Controller;

use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InteractionRetourTest extends WebTestCase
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
    }

    private function createUser(string $email, string $pseudo): RegisteredUser
    {
        $user = new RegisteredUser();

        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('VALIDATED');
        $user->setCity('Nancy');

        // coordonnées nécessaires dans votre projet
        $user->setLatitude(48.85);
        $user->setLongitude(2.35);

        $this->em->persist($user);

        return $user;
    }

    /**
     * Test 1
     * A like B → pas de match
     */
    public function testLikeCreatesInteractionButNoMatch(): void
    {
        $userA = $this->createUser('a@test.com', 'userA');
        $userB = $this->createUser('b@test.com', 'userB');

        $this->em->flush();

        $this->client->loginUser($userA);

        $this->client->request(
            'POST',
            '/interaction/' . $userB->getId() . '/like'
        );

        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true
        );

        $this->assertResponseIsSuccessful();
        $this->assertFalse($data['matched']);
    }

    /**
     * Test 2
     * B like A → match
     */
    public function testLikeBackCreatesMatch(): void
    {
        $userA = $this->createUser('a2@test.com', 'userA2');
        $userB = $this->createUser('b2@test.com', 'userB2');

        $this->em->flush();

        // A like B
        $this->client->loginUser($userA);
        $this->client->request('POST', '/interaction/' . $userB->getId() . '/like');

        // B like A
        $this->client->loginUser($userB);
        $this->client->request('POST', '/interaction/' . $userA->getId() . '/like');

        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true
        );

        $this->assertResponseIsSuccessful();
        $this->assertTrue($data['matched']);
    }

    /**
     * Test 3
     * Pass ne crée pas de match
     */
    public function testPassDoesNotCreateMatch(): void
    {
        $userA = $this->createUser('a3@test.com', 'userA3');
        $userB = $this->createUser('b3@test.com', 'userB3');

        $this->em->flush();

        $this->client->loginUser($userA);

        $this->client->request(
            'POST',
            '/interaction/' . $userB->getId() . '/pass'
        );

        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true
        );

        $this->assertResponseIsSuccessful();
        $this->assertFalse($data['matched']);
    }

    /**
     * Test 4
     * Like déjà existant
     */
    public function testDuplicateLikeDoesNotCreateNewInteraction(): void
    {
        $userA = $this->createUser('a4@test.com', 'userA4');
        $userB = $this->createUser('b4@test.com', 'userB4');

        $this->em->flush();

        $this->client->loginUser($userA);

        // premier like
        $this->client->request('POST', '/interaction/' . $userB->getId() . '/like');

        // deuxième like
        $this->client->request('POST', '/interaction/' . $userB->getId() . '/like');

        $data = json_decode(
            $this->client->getResponse()->getContent(),
            true
        );

        $this->assertResponseIsSuccessful();
        $this->assertFalse($data['matched']);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
