<?php

namespace App\Tests\Controller;

use App\Entity\Interaction;
use App\Entity\Preference;
use App\Entity\RegisteredUser;
use App\Enum\Gender;
use App\Enum\InteractionType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class DiscoverTest extends WebTestCase
{
    private EntityManagerInterface $entityManager;
    private KernelBrowser $client;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();

        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $this->createSchemaIfNeeded();
        $this->cleanDatabase();
    }

    private function createSchemaIfNeeded(): void
    {
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();

        if (empty($metadata)) {
            throw new \RuntimeException('Aucune métadonnée Doctrine trouvée.');
        }

        $schemaTool = new SchemaTool($this->entityManager);

        try {
            $schemaTool->dropSchema($metadata);
        } catch (\Throwable $e) {
        }

        $schemaTool->createSchema($metadata);
    }

    private function cleanDatabase(): void
    {
        $connection = $this->entityManager->getConnection();

        $connection->executeStatement('DELETE FROM interaction');
        $connection->executeStatement('DELETE FROM preference');
        $connection->executeStatement('DELETE FROM registered_user');
        $connection->executeStatement('DELETE FROM user');
    }

    private function createRegisteredUser(
        string $email,
        string $pseudo,
        Gender $gender,
        \DateTime $birthDate,
        float $latitude,
        float $longitude,
        bool $visible = true
    ): RegisteredUser {
        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword('test-password');
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('active');
        $user->setGender($gender);
        $user->setBirthDate($birthDate);
        $user->setLatitude($latitude);
        $user->setLongitude($longitude);
        $user->setCity('Nancy');
        $user->setZipCode('54000'); // requis pour le profil complet
        $user->setVisible($visible);

        $this->entityManager->persist($user);

        return $user;
    }

    private function createPreference(
        RegisteredUser $user,
        ?Gender $genderType = null,
        ?int $ageMin = null,
        ?int $ageMax = null,
        ?int $distanceMax = null
    ): Preference {
        $preference = new Preference();
        $preference->setUser($user);
        $preference->setGenderType($genderType);
        $preference->setAgeMin($ageMin);
        $preference->setAgeMax($ageMax);
        $preference->setDistanceMax($distanceMax);

        $user->setPreference($preference);

        $this->entityManager->persist($preference);

        return $preference;
    }

    public function testDiscoverRedirectsWhenUserIsNotLoggedIn(): void
    {
        $client = $this->client;

        $client->request('GET', '/discover');

        $this->assertResponseRedirects('/login');
    }

    public function testDiscoverDisplaysOnlyCompatibleProfiles(): void
    {
        $client = $this->client;

        $me = $this->createRegisteredUser(
            'me@test.com',
            'Moi',
            Gender::MALE,
            new \DateTime('2000-01-01'),
            48.6921,
            6.1844
        );

        $this->createPreference($me, Gender::FEMALE, 20, 30, 50);

        $this->createRegisteredUser(
            'alice@test.com',
            'Alice',
            Gender::FEMALE,
            new \DateTime('1999-01-01'),
            48.7000,
            6.1900,
            true
        );

        $this->createRegisteredUser(
            'far@test.com',
            'Farah',
            Gender::FEMALE,
            new \DateTime('1998-01-01'),
            43.2965,
            5.3698,
            true
        );

        $this->createRegisteredUser(
            'bob@test.com',
            'Bob',
            Gender::MALE,
            new \DateTime('1999-01-01'),
            48.7010,
            6.1910,
            true
        );

        $this->createRegisteredUser(
            'hidden@test.com',
            'Hidden',
            Gender::FEMALE,
            new \DateTime('1999-01-01'),
            48.7020,
            6.1920,
            false
        );

        $this->createRegisteredUser(
            'young@test.com',
            'Jeune',
            Gender::FEMALE,
            new \DateTime('2008-01-01'),
            48.7030,
            6.1930,
            true
        );

        $this->entityManager->flush();

        $client->loginUser($me);
        $crawler = $client->request('GET', '/discover');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Alice');
        $this->assertSelectorTextNotContains('body', 'Farah');
        $this->assertSelectorTextNotContains('body', 'Bob');
        $this->assertSelectorTextNotContains('body', 'Hidden');
        $this->assertSelectorTextNotContains('body', 'Jeune');
        $this->assertCount(1, $crawler->filter('.profile-card'));
    }

    public function testDiscoverExcludesProfilesAlreadyInteractedWith(): void
    {
        $client = $this->client;

        $me = $this->createRegisteredUser(
            'me2@test.com',
            'Moi2',
            Gender::MALE,
            new \DateTime('2000-01-01'),
            48.6921,
            6.1844
        );

        $this->createPreference($me, Gender::FEMALE, 20, 35, 50);

        $likedProfile = $this->createRegisteredUser(
            'liked@test.com',
            'LikedGirl',
            Gender::FEMALE,
            new \DateTime('1998-01-01'),
            48.7000,
            6.1900,
            true
        );

        $this->createRegisteredUser(
            'new@test.com',
            'NewGirl',
            Gender::FEMALE,
            new \DateTime('1997-01-01'),
            48.7010,
            6.1910,
            true
        );

        $interaction = new Interaction();
        $interaction->setFromUser($me);
        $interaction->setToUser($likedProfile);
        $interaction->setType(InteractionType::LIKE);

        $this->entityManager->persist($interaction);
        $this->entityManager->flush();

        $client->loginUser($me);
        $crawler = $client->request('GET', '/discover');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextNotContains('body', 'Likedgirl');
        $this->assertSelectorTextContains('body', 'Newgirl');
        $this->assertCount(1, $crawler->filter('.profile-card'));
    }

    public function testDiscoverShowsMaximumTenProfiles(): void
    {
        $client = $this->client;

        $me = $this->createRegisteredUser(
            'me3@test.com',
            'Moi3',
            Gender::MALE,
            new \DateTime('2000-01-01'),
            48.6921,
            6.1844
        );

        $this->createPreference($me, Gender::FEMALE, 18, 40, 100);

        for ($i = 1; $i <= 12; $i++) {
            $this->createRegisteredUser(
                "girl{$i}@test.com",
                "Girl{$i}",
                Gender::FEMALE,
                new \DateTime('1998-01-01'),
                48.6921 + ($i * 0.001),
                6.1844 + ($i * 0.001),
                true
            );
        }

        $this->entityManager->flush();

        $client->loginUser($me);
        $crawler = $client->request('GET', '/discover');

        $this->assertResponseIsSuccessful();
        $this->assertCount(10, $crawler->filter('.profile-card'));
    }
}
