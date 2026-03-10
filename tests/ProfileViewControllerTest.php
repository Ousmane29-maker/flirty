<?php

namespace App\Tests\Controller;

use App\Entity\CenterOfInterest;
use App\Entity\Picture;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProfileViewControllerTest extends WebTestCase
{
    private function createUser(
        EntityManagerInterface $em,
        string $email,
        string $pseudo,
        array $interests = [],
        bool $withPicture = true
    ): RegisteredUser {
        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('active');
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
            $em->persist($picture);
        }

        $em->persist($user);

        return $user;
    }

    public function testProfileApiReturnsExpectedJson(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $interest1 = new CenterOfInterest();
        $interest1->setName('Cinéma');
        $em->persist($interest1);

        $interest2 = new CenterOfInterest();
        $interest2->setName('Voyage');
        $em->persist($interest2);

        $interest3 = new CenterOfInterest();
        $interest3->setName('Lecture');
        $em->persist($interest3);

        $currentUser = $this->createUser(
            $em,
            'current@test.com',
            'currentUser',
            [$interest1, $interest2],
            false
        );

        $profileUser = $this->createUser(
            $em,
            'target@test.com',
            'targetUser',
            [$interest2, $interest3],
            true
        );

        $em->flush();

        $client->loginUser($currentUser);
        $client->request('GET', '/api/profile/' . $profileUser->getId());

        $this->assertResponseIsSuccessful();

        $data = json_decode($client->getResponse()->getContent(), true);

        $this->assertSame($profileUser->getId(), $data['id']);
        $this->assertSame('targetUser', $data['pseudo']);
        $this->assertSame('Nancy', $data['city']);
        $this->assertSame('Présentation test', $data['presentation']);

        $this->assertArrayHasKey('photos', $data);
        $this->assertCount(1, $data['photos']);
        $this->assertSame('test.jpg', $data['photos'][0]['path']);

        $this->assertArrayHasKey('interests', $data);
        $this->assertCount(2, $data['interests']);

        $this->assertArrayHasKey('commonInterestsCount', $data);
        $this->assertSame(1, $data['commonInterestsCount']);

        $this->assertSame('5 km', $data['distance']);
    }

    public function testProfileApiReturns404WhenProfileNotFound(): void
    {
        $client = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);

        $currentUser = new RegisteredUser();
        $currentUser->setEmail('auth@test.com');
        $currentUser->setPseudo('authUser');
        $currentUser->setRoles(['ROLE_USER']);
        $currentUser->setIsVerified(true);
        $currentUser->setStatus('active');
        $em->persist($currentUser);
        $em->flush();

        $client->loginUser($currentUser);
        $client->request('GET', '/api/profile/999999');

        $this->assertResponseStatusCodeSame(404);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Profil non trouvé', $data['error']);
    }

    public function testProfileApiReturns401WhenUserNotAuthenticated(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/profile/1');

        $this->assertResponseStatusCodeSame(401);

        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame('Non authentifié', $data['error']);
    }
}
