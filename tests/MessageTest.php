<?php

namespace App\Tests;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\MailerInterface;

class MessageTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em     = $this->client->getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($this->em);
        $classes    = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($classes);
        $schemaTool->createSchema($classes);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
    }

    private function createUser(string $email): RegisteredUser
    {
        $hasher = $this->client->getContainer()->get('security.user_password_hasher');

        $user = new RegisteredUser();
        $user->setEmail($email);
        $user->setPseudo('User_' . substr(md5($email), 0, 8));
        $user->setPassword($hasher->hashPassword($user, 'Password123!'));
        $user->setRoles(['ROLE_USER']);
        $user->setIsVerified(true);
        $user->setStatus('VALIDATED');
        $user->setBirthDate(new \DateTime('2000-01-01'));

        $this->em->persist($user);
        $this->em->flush();
        return $user;
    }

    private function createConversation(RegisteredUser $u1, RegisteredUser $u2): Conversation
    {
        $conv = new Conversation();
        $conv->setUser1($u1);
        $conv->setUser2($u2);
        $this->em->persist($conv);
        $this->em->flush();
        return $conv;
    }

    private function createMutualLike(RegisteredUser $u1, RegisteredUser $u2): MutualLike
    {
        $like = new MutualLike();
        $like->setUser1($u1);
        $like->setUser2($u2);
        $this->em->persist($like);
        $this->em->flush();
        return $like;
    }

    private function mockServices(): void
    {
        $notif = $this->createMock(NotificationService::class);
        $this->client->getContainer()->set(NotificationService::class, $notif);

        $mailer = $this->createMock(MailerInterface::class);
        $this->client->getContainer()->set(MailerInterface::class, $mailer);
    }

    private function postSend(int $otherId, mixed $body): array
    {
        $this->client->request(
            'POST',
            "/messages/$otherId/send",
            [], [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode($body)
        );
        return [
            'statusCode' => $this->client->getResponse()->getStatusCode(),
            'data'       => (array) json_decode((string) $this->client->getResponse()->getContent(), true),
        ];
    }

    public function testSendReturns401WhenNotAuthenticated(): void
    {
        $this->client->request(
            'POST', '/messages/1/send',
            [], [], ['CONTENT_TYPE' => 'application/json'],
            '{"message":"Bonjour"}'
        );

        $this->assertSame(401, $this->client->getResponse()->getStatusCode());
        $data = (array) json_decode((string) $this->client->getResponse()->getContent(), true);
        $this->assertArrayHasKey('error', $data);
    }

    public function testSendReturns404WhenOtherUserNotFound(): void
    {
        $sender = $this->createUser('sender@conv.test');
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend(99999, ['message' => 'Bonjour']);

        $this->assertSame(404, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testSendReturns400WhenMessageIsEmpty(): void
    {
        $sender = $this->createUser('sender2@conv.test');
        $recipient = $this->createUser('recipient2@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => '   ']);

        $this->assertSame(400, $status);
        $this->assertStringContainsStringIgnoringCase('vide', (string) $data['error']);
    }

    public function testSendReturns400WhenMessageTooLong(): void
    {
        $sender    = $this->createUser('sender3@conv.test');
        $recipient = $this->createUser('recipient3@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => str_repeat('a', 1001)]);

        $this->assertSame(400, $status);
        $this->assertStringContainsStringIgnoringCase('long', (string) $data['error']);
    }

    public function testSendReturns400WhenMessageContainsHttpLink(): void
    {
        $sender    = $this->createUser('sender4@conv.test');
        $recipient = $this->createUser('recipient4@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);
        $this->client->loginUser($sender);

        $link = 'http' . '://example.com';
        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => "Regarde $link"]);

        $this->assertSame(400, $status);
        $this->assertStringContainsStringIgnoringCase('lien', (string) $data['error']);
    }

    public function testSendReturns400WhenMessageContainsWwwLink(): void
    {
        $sender    = $this->createUser('sender5@conv.test');
        $recipient = $this->createUser('recipient5@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Va sur www.example.com']);

        $this->assertSame(400, $status);
        $this->assertStringContainsStringIgnoringCase('lien', (string) $data['error']);
    }

    public function testSendReturns403WhenNoConversationAndNoMutualLike(): void
    {
        $sender    = $this->createUser('sender6@conv.test');
        $recipient = $this->createUser('recipient6@conv.test');
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Bonjour !']);

        $this->assertSame(403, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testSendReturns404WhenMutualLikeExistsButNoConversation(): void
    {
        $sender    = $this->createUser('sender7@conv.test');
        $recipient = $this->createUser('recipient7@conv.test');
        $this->createMutualLike($sender, $recipient);
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Bonjour !']);

        $this->assertSame(404, $status);
        $this->assertStringContainsStringIgnoringCase('introuvable', (string) $data['error']);
    }

    public function testSendReturns403WhenPendingAndAlreadyHasMessage(): void
    {
        $sender    = $this->createUser('sender8@conv.test');
        $recipient = $this->createUser('recipient8@conv.test');
        $conv      = $this->createConversation($sender, $recipient);

        $msg = new Message();
        $msg->setConversation($conv);
        $msg->setAuthor($sender);
        $msg->setContenu('Premier message');
        $msg->setSendingDate(new \DateTime());
        $msg->setIsRead(false);
        $this->em->persist($msg);
        $this->em->flush();

        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Deuxième message']);

        $this->assertSame(403, $status);
        $this->assertStringContainsStringIgnoringCase('match', (string) $data['error']);
    }

    public function testSendReturns200WithSuccessWhenMutualLikeExists(): void
    {
        $sender    = $this->createUser('sender9@conv.test');
        $recipient = $this->createUser('recipient9@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);

        $this->mockServices();
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Bonjour !']);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);
        $this->assertSame('Bonjour !', $data['content']);
    }

    public function testSendReturns200ForFirstMessageWithoutMatch(): void
    {
        $sender    = $this->createUser('sender10@conv.test');
        $recipient = $this->createUser('recipient10@conv.test');
        $this->createConversation($sender, $recipient);

        $this->mockServices();
        $this->client->loginUser($sender);

        ['statusCode' => $status, 'data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Premier message !']);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);
    }

    public function testSendResponseContainsSendingDateInHiFormat(): void
    {
        $sender    = $this->createUser('sender11@conv.test');
        $recipient = $this->createUser('recipient11@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);

        $this->mockServices();
        $this->client->loginUser($sender);

        ['data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Test date']);

        $this->assertArrayHasKey('sendingDate', $data);
        $this->assertMatchesRegularExpression('/^\d{2}:\d{2}$/', (string) $data['sendingDate']);
    }

    public function testSendResponseContainsCorrectAuthorId(): void
    {
        $sender    = $this->createUser('sender12@conv.test');
        $recipient = $this->createUser('recipient12@conv.test');
        $this->createConversation($sender, $recipient);
        $this->createMutualLike($sender, $recipient);

        $this->mockServices();
        $this->client->loginUser($sender);

        ['data' => $data] = $this->postSend($recipient->getId(), ['message' => 'Test authorId']);

        $this->assertArrayHasKey('authorId', $data);
        $this->assertSame($sender->getId(), $data['authorId']);
    }
}
