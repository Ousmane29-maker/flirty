<?php

namespace App\Tests\Controller;

use App\Entity\RegisteredUser;
use App\Repository\InteractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class InteractionTest extends WebTestCase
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

        // Nettoyage de la base de test
        $this->em->createQuery('DELETE FROM App\Entity\Interaction i')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
        $this->em->clear();
    }


    private function createUser(string $pseudoSuffix): RegisteredUser
    {
        $user = new RegisteredUser();
        $user->setPseudo('User' . $pseudoSuffix);
        $user->setEmail('user_' . $pseudoSuffix . '@test.com');
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
        $user->setStatus('VALIDATED');
        $user->setIsVerified(true);

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }


    /**
     * Un utilisateur non connecté ne doit pas pouvoir créer d'interaction.
     * Selon la config security.yaml, la route peut retourner 302 (redirect login),
     * 401 (unauthorized) ou 404 (getUser() retourne null → "Utilisateur non trouvé").
     */
    public function test_interaction_requires_authentication(): void
    {
        $target = $this->createUser(uniqid());

        $this->client->request('POST', '/interaction/' . $target->getId() . '/like', [], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $response = $this->client->getResponse();
        $statusCode = $response->getStatusCode();

        // La route n'est pas protégée par access_control mais getUser() retourne null
        // → le contrôleur renvoie 404. On accepte aussi 302 et 401 si la config change.
        $this->assertContains(
            $statusCode,
            [302, 401, 404],
            sprintf(
                'Un utilisateur non connecté ne doit pas pouvoir créer une interaction (reçu: %d)',
                $statusCode
            )
        );

        // Si c'est un 404 JSON, vérifier qu'il y a bien un message d'erreur
        if ($statusCode === 404) {
            $data = json_decode($response->getContent(), true);
            $this->assertArrayHasKey('error', $data);
        }
    }

    /**
     * Un like valide doit créer une interaction en base et retourner un JSON success.
     */
    public function test_like_creates_interaction(): void
    {
        $fromUser = $this->createUser(uniqid());
        $toUser   = $this->createUser(uniqid());

        $this->client->loginUser($fromUser);

        $this->client->request('POST', '/interaction/' . $toUser->getId() . '/like', [], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('success', $data['status']);
        $this->assertSame('like', $data['type']);

        // Vérification en base
        $interactionRepo = static::getContainer()->get(InteractionRepository::class);
        $interactions = $interactionRepo->findBy(['fromUser' => $fromUser]);
        $this->assertCount(1, $interactions);
        $this->assertSame('like', $interactions[0]->getType()->value);
    }

    /**
     * Un pass valide doit créer une interaction de type pass.
     */
    public function test_pass_creates_interaction(): void
    {
        $fromUser = $this->createUser(uniqid());
        $toUser   = $this->createUser(uniqid());

        $this->client->loginUser($fromUser);

        $this->client->request('POST', '/interaction/' . $toUser->getId() . '/pass', [], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('success', $data['status']);
        $this->assertSame('pass', $data['type']);

        $interactionRepo = static::getContainer()->get(InteractionRepository::class);
        $interactions = $interactionRepo->findBy(['fromUser' => $fromUser]);
        $this->assertCount(1, $interactions);
        $this->assertSame('pass', $interactions[0]->getType()->value);
    }

    /**
     * Un type d'interaction invalide doit retourner une erreur 400.
     */
    public function test_invalid_type_returns_400(): void
    {
        $fromUser = $this->createUser(uniqid());
        $toUser   = $this->createUser(uniqid());

        $this->client->loginUser($fromUser);

        $this->client->request('POST', '/interaction/' . $toUser->getId() . '/invalid_type', [], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $this->assertResponseStatusCodeSame(400);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    /**
     * Une interaction vers un utilisateur inexistant doit retourner 404.
     */
    public function test_unknown_user_returns_404(): void
    {
        $fromUser = $this->createUser(uniqid());

        $this->client->loginUser($fromUser);

        $this->client->request('POST', '/interaction/999999/like', [], [], [
            'HTTP_X-Requested-With' => 'XMLHttpRequest',
        ]);

        $this->assertResponseStatusCodeSame(404);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
