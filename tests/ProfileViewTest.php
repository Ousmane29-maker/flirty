<?php

namespace App\Tests\Controller;

use App\Entity\CenterOfInterest;
use App\Entity\Picture;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ProfileViewTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;
    private UserPasswordHasherInterface $hasher;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();
        $container    = $this->client->getContainer();

        $this->em     = $container->get(EntityManagerInterface::class);
        $this->hasher = $container->get(UserPasswordHasherInterface::class);

        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
        $this->em->clear();
    }

    private function createUser(
        string $email,
        string $pseudo,
        array $interests = [],
        bool $withPicture = true
    ): RegisteredUser {
        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword($this->hasher->hashPassword($user, 'Password123!'));
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('VALIDATED');
        $user->setCity('Nancy');
        $user->setPresentation('Présentation test');
        $user->setBirthDate(new \DateTime('2000-01-01'));

        foreach ($interests as $interest) {
            $user->addCenterOfInterest($interest);
        }

        if ($withPicture) {
            $picture = new Picture();
            $picture->setPath('test.jpg');
            $picture->setIsProfilePicture(true);
            $user->addPicture($picture);
            $this->em->persist($picture);
        }

        $this->em->persist($user);

        return $user;
    }

    public function testProfileApiReturnsExpectedJson(): void
    {
        $interest1 = new CenterOfInterest();
        $interest1->setName('Cinéma');
        $this->em->persist($interest1);

        $interest2 = new CenterOfInterest();
        $interest2->setName('Voyage');
        $this->em->persist($interest2);

        $interest3 = new CenterOfInterest();
        $interest3->setName('Lecture');
        $this->em->persist($interest3);

        $currentUser = $this->createUser('current@test.com', 'currentUser', [$interest1, $interest2], false);
        $profileUser = $this->createUser('target@test.com', 'targetUser', [$interest2, $interest3], true);

        $this->em->flush();

        $this->client->loginUser($currentUser);
        $this->client->request('GET', '/api/profile/' . $profileUser->getId());

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertSame($profileUser->getId(), $data['id']);
        $this->assertSame($profileUser->getPseudo(), $data['pseudo']);
        $this->assertSame('Nancy', $data['city']);
        $this->assertSame('Présentation test', $data['presentation']);

        $this->assertArrayHasKey('photos', $data);
        $this->assertCount(1, $data['photos']);
        $this->assertSame('test.jpg', $data['photos'][0]['path']);

        $this->assertArrayHasKey('interests', $data);
        $this->assertCount(2, $data['interests']);

        $this->assertArrayHasKey('commonInterestsCount', $data);
        $this->assertSame(1, $data['commonInterestsCount']);

        // La distance vaut '5 km' car les deux users n'ont pas de coordonnées GPS
        $this->assertSame('5 km', $data['distance']);
    }

    public function testProfileApiReturns404WhenProfileNotFound(): void
    {
        $currentUser = $this->createUser('auth@test.com', 'authUser', [], false);
        $this->em->flush();

        $this->client->loginUser($currentUser);
        $this->client->request('GET', '/api/profile/999999');

        $this->assertResponseStatusCodeSame(404);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertSame('Profil non trouvé', $data['error']);
    }

    public function testProfileApiReturns401WhenUserNotAuthenticated(): void
    {
        // Créer un vrai user pour avoir un ID valide en base
        $user = $this->createUser('target2@test.com', 'targetUser2', [], false);
        $this->em->flush();

        // Requête sans authentification sur un ID qui existe
        $this->client->request('GET', '/api/profile/' . $user->getId());

        // Symfony redirige (302) ou retourne 401 selon la config security.yaml.
        // Si la route n'est pas dans access_control, le contrôleur gère lui-même le 401.
        $statusCode = $this->client->getResponse()->getStatusCode();
        $this->assertContains(
            $statusCode,
            [302, 401],
            "Un utilisateur non connecté doit recevoir 302 ou 401, reçu: $statusCode"
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
