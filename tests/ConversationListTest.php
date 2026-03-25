<?php

namespace App\Tests\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ConversationListTest extends WebTestCase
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
        $user->setStatus('valid');
        $user->setCity('Nancy');
        $user->setLatitude(48.6921);
        $user->setLongitude(6.1844);

        $this->em->persist($user);

        return $user;
    }

    private function createConversation(RegisteredUser $user1, RegisteredUser $user2): Conversation
    {
        $conversation = new Conversation();
        $conversation->setUser1($user1);
        $conversation->setUser2($user2);

        $this->em->persist($conversation);

        return $conversation;
    }

    private function createMessage(
        Conversation $conversation,
        RegisteredUser $author,
        string $contenu,
        bool $isRead = false
    ): Message {
        $message = new Message();
        $message->setConversation($conversation);
        $message->setAuthor($author);
        $message->setContenu($contenu);
        $message->setIsRead($isRead);
        $message->setSendingDate(new \DateTime());

        $conversation->addMessage($message);

        $this->em->persist($message);

        return $message;
    }

    private function createMutualLike(RegisteredUser $user1, RegisteredUser $user2): MutualLike
    {
        $mutualLike = new MutualLike();
        $mutualLike->setUser1($user1);
        $mutualLike->setUser2($user2);

        $this->em->persist($mutualLike);

        return $mutualLike;
    }

    public function testAuthenticatedUserCanAccessConversationList(): void
    {
        $user = $this->createUser('conv1@test.com', 'convUser1');
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Discussions');
        $this->assertSelectorTextContains('body', 'Sélectionnez une conversation');
    }

    public function testConversationListDisplaysEmptyMessageWhenUserHasNoConversation(): void
    {
        $user = $this->createUser('conv2@test.com', 'convUser2');
        $this->em->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Aucune conversation.');
    }

    public function testConversationListDisplaysOtherUserPseudo(): void
    {
        $user = $this->createUser('conv3@test.com', 'convUser3');
        $other = $this->createUser('other3@test.com', 'AliceConversation');

        $conversation = $this->createConversation($user, $other);
        $this->createMessage($conversation, $other, 'Bonjour !');

        $this->em->flush();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();

        $content = $crawler->filter('body')->text();
        $this->assertStringContainsString('Aliceconversation', $content);
        $this->assertStringContainsString('Bonjour !', $content);
    }

    public function testConversationListOnlyDisplaysCurrentUserConversations(): void
    {
        $user = $this->createUser('conv4@test.com', 'convUser4');
        $visibleUser = $this->createUser('visible4@test.com', 'VisibleFriend');
        $hiddenOwner = $this->createUser('hidden4@test.com', 'HiddenOwner');
        $hiddenFriend = $this->createUser('hiddenfriend4@test.com', 'HiddenFriend');

        $conversationVisible = $this->createConversation($user, $visibleUser);
        $this->createMessage($conversationVisible, $visibleUser, 'Message visible');

        $conversationHidden = $this->createConversation($hiddenOwner, $hiddenFriend);
        $this->createMessage($conversationHidden, $hiddenFriend, 'Message cache');

        $this->em->flush();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();

        $content = $crawler->filter('body')->text();
        $this->assertStringContainsString('Visiblefriend', $content);
        $this->assertStringContainsString('Message visible', $content);
        $this->assertStringNotContainsString('Hiddenfriend', $content);
        $this->assertStringNotContainsString('Message cache', $content);
    }

    public function testMatchedConversationAppearsInConversationList(): void
    {
        $user = $this->createUser('conv5@test.com', 'convUser5');
        $matchedUser = $this->createUser('matched5@test.com', 'MatchedUser');

        $conversation = $this->createConversation($user, $matchedUser);
        $this->createMessage($conversation, $matchedUser, 'Salut match');
        $this->createMutualLike($user, $matchedUser);

        $this->em->flush();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();

        $content = $crawler->filter('body')->text();
        $this->assertStringContainsString('Matcheduser', $content);
        $this->assertStringContainsString('Salut match', $content);
    }

    public function testPendingConversationAppearsInConversationList(): void
    {
        $user = $this->createUser('conv6@test.com', 'convUser6');
        $pendingUser = $this->createUser('pending6@test.com', 'PendingUser');

        $conversation = $this->createConversation($user, $pendingUser);
        $this->createMessage($conversation, $user, 'Premier message');

        $this->em->flush();

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/conversations');

        $this->assertResponseIsSuccessful();

        $content = $crawler->filter('body')->text();
        $this->assertStringContainsString('Pendinguser', $content);
        $this->assertStringContainsString('Premier message', $content);
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
