<?php

// tests/ReportTest.php
namespace App\Tests;

use App\Entity\RegisteredUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ReportTest extends WebTestCase
{
    private function createUser($email, $pseudo): RegisteredUser
    {
        $em = static::getContainer()->get('doctrine')->getManager();

        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo($pseudo);
        $user->setPassword('password');
        $user->setVisible(true);

        $user->setStatus('active');

        $em->persist($user);
        $em->flush();

        return $user;
    }

    public function testReportUser(): void
    {
        $client = static::createClient();
        $me = $this->createUser('me@test.com', 'Me');
        $target = $this->createUser('target@test.com', 'Target');

        $client->loginUser($me);

        // Test du signalement
        $client->request('POST', '/api/report/user/' . $target->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode([
            'reason' => 'Spam',
            'description' => 'Test'
        ]));

        $this->assertResponseIsSuccessful();
    }

    public function testDoubleReportConstraint(): void
    {
        $client = static::createClient();
        $me = $this->createUser('reporter@test.com', 'Reporter');
        $target = $this->createUser('victim@test.com', 'Victim');

        $client->loginUser($me);

        $payload = json_encode([
            'reason' => 'Harcèlement',
            'description' => 'Test'
        ]);

        // first call
        $client->request('POST', '/api/report/user/' . $target->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], $payload);

        $this->assertResponseIsSuccessful();

        $responseData1 = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData1['success']);

        // second call (Antispam 24h)
        $client->request('POST', '/api/report/user/' . $target->getId(), [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], $payload);

        $this->assertResponseStatusCodeSame(429);

        $responseData2 = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('déjà signalé', $responseData2['error']);
    }
}
