<?php

namespace App\Tests;

use App\Entity\RegisteredUser;
use App\Entity\Message;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PremierMessageTest extends WebTestCase
{
    private function createUser($client, string $email): RegisteredUser
    {
        $container = $client->getContainer();
        $em = $container->get('doctrine')->getManager();
        $hasher = $container->get('security.user_password_hasher');

        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo('User_' . uniqid());
        $user->setPassword($hasher->hashPassword($user, 'Password123!'));
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('VALIDATED');
        $user->setBirthDate(new \DateTime('2000-01-01'));

        $em->persist($user);
        $em->flush();

        return $user;
    }

    public function testSendFirstMessageSuccess(): void
    {
        $client = static::createClient();
        $sender = $this->createUser($client, 'sender@test.com');
        $recipient = $this->createUser($client, 'recipient@test.com');

        $client->loginUser($sender);

        // On envoie un JSON car le contrôleur fait un json_decode($request->getContent())
        $client->request('POST', '/api/premier-message', [], [], [], json_encode([
            'recipientId' => $recipient->getId(),
            'message' => 'Salut ! Ton profil est super.'
        ]));

        $this->assertResponseIsSuccessful();
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertTrue($data['success']);

        // Vérification en base de données
        $em = $client->getContainer()->get('doctrine')->getManager();
        $message = $em->getRepository(Message::class)->findOneBy(['contenu' => 'Salut ! Ton profil est super.']);
        $this->assertNotNull($message);
    }

    public function testMessageWithLinkIsForbidden(): void
    {
        $client = static::createClient();
        $sender = $this->createUser($client, 'spammer@test.com');
        $recipient = $this->createUser($client, 'victim@test.com');
        $client->loginUser($sender);

        $client->request('POST', '/api/premier-message', [], [], [], json_encode([
            'recipientId' => $recipient->getId(),
            'message' => 'Clique ici : http://arnaque.com'
        ]));

        $this->assertResponseStatusCodeSame(400);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertEquals('Les liens ne sont pas autorisés.', $data['error']);
    }

    public function testCannotSendTwoMessagesBeforeMatch(): void
    {
        $client = static::createClient();
        $sender = $this->createUser($client, 'insistant@test.com');
        $recipient = $this->createUser($client, 'target@test.com');
        $client->loginUser($sender);

        $payload = json_encode([
            'recipientId' => $recipient->getId(),
            'message' => 'Premier message'
        ]);

        // Premier envoi : OK
        $client->request('POST', '/api/premier-message', [], [], [], $payload);
        $this->assertResponseIsSuccessful();

        // Deuxième envoi : DOIT ÉCHOUER (403 Forbidden)
        $client->request('POST', '/api/premier-message', [], [], [], json_encode([
            'recipientId' => $recipient->getId(),
            'message' => 'Deuxième message'
        ]));

        $this->assertResponseStatusCodeSame(403);
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertEquals('Vous ne pouvez envoyer qu’un seul message avant un match.', $data['error']);
    }
}
