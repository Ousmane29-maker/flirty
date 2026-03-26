<?php

// tests/ConversationBlockTest.php
namespace App\Tests;

use App\Entity\Conversation;
use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ConversationBlockTest extends WebTestCase
{
    private function createUser(string $email, string $pseudo): RegisteredUser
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

    private function createMutualLike(RegisteredUser $user1, RegisteredUser $user2): void
    {
        $em = static::getContainer()->get('doctrine')->getManager();

        $mutualLike = new MutualLike();
        $mutualLike->setUser1($user1);
        $mutualLike->setUser2($user2);

        $em->persist($mutualLike);
        $em->flush();
    }

    private function createConversation(RegisteredUser $user1, RegisteredUser $user2): Conversation
    {
        $em = static::getContainer()->get('doctrine')->getManager();

        $conversation = new Conversation();
        $conversation->setUser1($user1);
        $conversation->setUser2($user2);

        $em->persist($conversation);
        $em->flush();

        return $conversation;
    }

    public function testBlockConversation(): void
    {
        $client = static::createClient();
        $me = $this->createUser('blocker@test.com', 'Blocker');
        $other = $this->createUser('blocked@test.com', 'Blocked');

        $this->createMutualLike($me, $other);
        $this->createConversation($me, $other);

        $client->loginUser($me);

        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);

        $this->assertResponseIsSuccessful();

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
    }

    public function testDoubleBlockReturns400(): void
    {
        $client = static::createClient();
        $me = $this->createUser('blocker2@test.com', 'Blocker2');
        $other = $this->createUser('blocked2@test.com', 'Blocked2');

        $this->createMutualLike($me, $other);
        $this->createConversation($me, $other);

        $client->loginUser($me);

        // Premier blocage
        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseIsSuccessful();

        // Second blocage → doit retourner 400
        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseStatusCodeSame(400);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('bloquée', $responseData['error']);
    }

    public function testUnblockConversation(): void
    {
        $client = static::createClient();
        $me = $this->createUser('unblocker@test.com', 'Unblocker');
        $other = $this->createUser('unblocked@test.com', 'Unblocked');

        $this->createMutualLike($me, $other);
        $this->createConversation($me, $other);

        $client->loginUser($me);

        // Bloquer d'abord
        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseIsSuccessful();

        // Débloquer
        $client->request('POST', '/messages/' . $other->getId() . '/unblock', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseIsSuccessful();

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($responseData['success']);
    }

    public function testOnlyBlockerCanUnblock(): void
    {
        $client = static::createClient();
        $me = $this->createUser('initiator@test.com', 'Initiator');
        $other = $this->createUser('victim@test.com', 'Victim');

        $this->createMutualLike($me, $other);
        $this->createConversation($me, $other);

        // Me bloque Other
        $client->loginUser($me);
        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseIsSuccessful();

        // Other tente de débloquer → doit retourner 403
        $client->loginUser($other);
        $client->request('POST', '/messages/' . $me->getId() . '/unblock', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseStatusCodeSame(403);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('autorisé', $responseData['error']);
    }

    public function testSendMessageBlockedConversation(): void
    {
        $client = static::createClient();
        $me = $this->createUser('sender@test.com', 'Sender');
        $other = $this->createUser('receiver@test.com', 'Receiver');

        $this->createMutualLike($me, $other);
        $this->createConversation($me, $other);

        $client->loginUser($me);

        // Bloquer la conversation
        $client->request('POST', '/messages/' . $other->getId() . '/block', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ]);
        $this->assertResponseIsSuccessful();

        // Tenter d'envoyer un message → doit retourner 403
        $client->request('POST', '/messages/' . $other->getId() . '/send', [], [], [
            'CONTENT_TYPE' => 'application/json'
        ], json_encode(['message' => 'Bonjour !']));

        $this->assertResponseStatusCodeSame(403);

        $responseData = json_decode($client->getResponse()->getContent(), true);
        $this->assertStringContainsString('bloquée', $responseData['error']);
    }
}
