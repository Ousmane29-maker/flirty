<?php

namespace App\Tests;

use App\Entity\Notification;
use App\Entity\Preference;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class NotificationTest extends WebTestCase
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

    private function createPreference(RegisteredUser $user, bool $match = true, bool $message = true, bool $like = true): Preference
    {
        $pref = new Preference();
        $pref->setUser($user);
        $pref->setNotifMatch($match);
        $pref->setNotifMessage($message);
        $pref->setNotifLike($like);

        $this->em->persist($pref);
        $this->em->flush();

        // Rafraîchir l'utilisateur pour que getPreference() retourne l'objet persisté
        $this->em->refresh($user);

        return $pref;
    }

    private function createNotification(RegisteredUser $recipient, string $type, bool $isRead = false): Notification
    {
        $notif = new Notification();
        $notif->setRecipient($recipient);
        $notif->setType($type);
        $notif->setMessage('Notif de test');
        $notif->setIsRead($isRead);

        $this->em->persist($notif);
        $this->em->flush();

        return $notif;
    }

    private function postJson(string $url, array $payload): array
    {
        $this->client->request(
            'POST', $url,
            [], [],
            ['CONTENT_TYPE' => 'application/json'],
            (string) json_encode($payload)
        );

        return [
            'statusCode' => $this->client->getResponse()->getStatusCode(),
            'data'       => (array) json_decode((string) $this->client->getResponse()->getContent(), true),
        ];
    }

    // ── NotificationSettingsController::save() ─────────────────────

    public function testSaveSettingsReturns401WhenNotAuthenticated(): void
    {
        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/settings', [
            'notifMatch'   => true,
            'notifMessage' => true,
            'notifLike'    => true,
        ]);

        $this->assertSame(401, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testSaveSettingsCreatesPreferenceWhenNoneExists(): void
    {
        $user = $this->createUser('settings1@notif.test');
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/settings', [
            'notifMatch'   => false,
            'notifMessage' => true,
            'notifLike'    => false,
        ]);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->refresh($user);
        $pref = $user->getPreference();
        $this->assertNotNull($pref);
        $this->assertFalse($pref->isNotifMatch());
        $this->assertTrue($pref->isNotifMessage());
        $this->assertFalse($pref->isNotifLike());
    }

    public function testSaveSettingsUpdatesExistingPreference(): void
    {
        $user = $this->createUser('settings2@notif.test');
        $this->createPreference($user, true, true, true);
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/settings', [
            'notifMatch'   => false,
            'notifMessage' => false,
            'notifLike'    => false,
        ]);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $pref = $this->em->getRepository(Preference::class)->findOneBy(['user' => $user]);
        $this->assertFalse($pref->isNotifMatch());
        $this->assertFalse($pref->isNotifMessage());
        $this->assertFalse($pref->isNotifLike());
    }

    public function testSaveSettingsAllTrue(): void
    {
        $user = $this->createUser('settings3@notif.test');
        $this->createPreference($user, false, false, false);
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/settings', [
            'notifMatch'   => true,
            'notifMessage' => true,
            'notifLike'    => true,
        ]);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $pref = $this->em->getRepository(Preference::class)->findOneBy(['user' => $user]);
        $this->assertTrue($pref->isNotifMatch());
        $this->assertTrue($pref->isNotifMessage());
        $this->assertTrue($pref->isNotifLike());
    }

    public function testSaveSettingsDefaultsToTrueWhenKeyMissing(): void
    {
        $user = $this->createUser('settings4@notif.test');
        $this->createPreference($user, false, false, false);
        $this->client->loginUser($user);

        // payload vide → tous les champs absents → doivent valoir true (comportement $bool)
        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/settings', []);

        $this->assertSame(200, $status);

        $this->em->clear();
        $pref = $this->em->getRepository(Preference::class)->findOneBy(['user' => $user]);
        $this->assertTrue($pref->isNotifMatch());
        $this->assertTrue($pref->isNotifMessage());
        $this->assertTrue($pref->isNotifLike());
    }

    // ── NotificationController::markRead() ─────────────────────────

    public function testMarkReadReturns404WhenNotifNotFound(): void
    {
        $user = $this->createUser('read1@notif.test');
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/99999/read', []);

        $this->assertSame(404, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testMarkReadReturns404WhenNotifBelongsToOtherUser(): void
    {
        $owner  = $this->createUser('owner@notif.test');
        $other  = $this->createUser('other@notif.test');
        $notif  = $this->createNotification($owner, Notification::TYPE_MESSAGE);

        $this->client->loginUser($other);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/notifications/{$notif->getId()}/read", []);

        $this->assertSame(404, $status);
    }

    public function testMarkReadSetsIsReadToTrue(): void
    {
        $user  = $this->createUser('read2@notif.test');
        $notif = $this->createNotification($user, Notification::TYPE_LIKE, false);
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/notifications/{$notif->getId()}/read", []);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $updated = $this->em->getRepository(Notification::class)->find($notif->getId());
        $this->assertTrue($updated->isRead());
    }

    // ── NotificationController::delete() ───────────────────────────

    public function testDeleteReturns404WhenNotifNotFound(): void
    {
        $user = $this->createUser('del1@notif.test');
        $this->client->loginUser($user);

        ['statusCode' => $status] = $this->postJson('/api/notifications/99999/delete', []);

        $this->assertSame(404, $status);
    }

    public function testDeleteReturns404WhenNotifBelongsToOtherUser(): void
    {
        $owner = $this->createUser('owner2@notif.test');
        $other = $this->createUser('other2@notif.test');
        $notif = $this->createNotification($owner, Notification::TYPE_MATCH);

        $this->client->loginUser($other);

        ['statusCode' => $status] = $this->postJson("/api/notifications/{$notif->getId()}/delete", []);

        $this->assertSame(404, $status);
    }

    public function testDeleteRemovesNotificationFromDatabase(): void
    {
        $user  = $this->createUser('del2@notif.test');
        $notif = $this->createNotification($user, Notification::TYPE_MESSAGE);
        $id    = $notif->getId();
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/notifications/$id/delete", []);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $this->assertNull($this->em->getRepository(Notification::class)->find($id));
    }

    // ── NotificationController::markAllRead() ──────────────────────

    public function testMarkAllReadReturns401WhenNotAuthenticated(): void
    {
        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/mark-all-read', []);

        $this->assertSame(401, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testMarkAllReadSetsAllNotificationsAsRead(): void
    {
        $user = $this->createUser('markall@notif.test');
        $this->createNotification($user, Notification::TYPE_LIKE,    false);
        $this->createNotification($user, Notification::TYPE_MATCH,   false);
        $this->createNotification($user, Notification::TYPE_MESSAGE, false);
        $this->client->loginUser($user);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/notifications/mark-all-read', []);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $notifs = $this->em->getRepository(Notification::class)->findBy(['recipient' => $user]);
        foreach ($notifs as $n) {
            $this->assertTrue($n->isRead(), "La notification #{$n->getId()} devrait être lue");
        }
    }

    public function testMarkAllReadDoesNotAffectOtherUsersNotifications(): void
    {
        $user1 = $this->createUser('markall1@notif.test');
        $user2 = $this->createUser('markall2@notif.test');

        $this->createNotification($user1, Notification::TYPE_LIKE, false);
        $notifUser2 = $this->createNotification($user2, Notification::TYPE_LIKE, false);

        $this->client->loginUser($user1);
        $this->postJson('/api/notifications/mark-all-read', []);

        $this->em->clear();
        $unchanged = $this->em->getRepository(Notification::class)->find($notifUser2->getId());
        $this->assertFalse($unchanged->isRead());
    }

    // ── NotificationController::unreadCount() ──────────────────────

    public function testUnreadCountReturnsZeroWhenNoNotifications(): void
    {
        $user = $this->createUser('count1@notif.test');
        $this->client->loginUser($user);

        $this->client->request('GET', '/api/notifications/unread-count');
        $data = (array) json_decode((string) $this->client->getResponse()->getContent(), true);

        $this->assertSame(200, $this->client->getResponse()->getStatusCode());
        $this->assertSame(0, $data['count']);
    }

    public function testUnreadCountReturnsCorrectNumber(): void
    {
        $user = $this->createUser('count2@notif.test');
        $this->createNotification($user, Notification::TYPE_LIKE,    false); // non lue
        $this->createNotification($user, Notification::TYPE_MATCH,   false); // non lue
        $this->createNotification($user, Notification::TYPE_MESSAGE, true);  // lue
        $this->client->loginUser($user);

        $this->client->request('GET', '/api/notifications/unread-count');
        $data = (array) json_decode((string) $this->client->getResponse()->getContent(), true);

        $this->assertSame(2, $data['count']);
    }
}
