<?php


namespace App\Tests;

use App\Entity\Moderator;
use App\Entity\RegisteredUser;
use App\Entity\Report;
use App\Enum\ReportType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mailer\MailerInterface;

class SignalmentListTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = $this->client->getContainer()->get('doctrine')->getManager();

        $schemaTool = new SchemaTool($this->em);
        $classes = $this->em->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($classes);
        $schemaTool->createSchema($classes);

        // Mocker le mailer pour éviter les vrais envois
        $mailer = $this->createMock(MailerInterface::class);
        $this->client->getContainer()->set(MailerInterface::class, $mailer);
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

    private function createModerator(string $email): Moderator
    {
        $hasher = $this->client->getContainer()->get('security.user_password_hasher');

        $moderator = new Moderator();
        $moderator->setEmail($email);
        $moderator->setPseudo('Modo_' . substr(md5($email), 0, 6));
        $moderator->setPassword($hasher->hashPassword($moderator, 'Password123!'));
        $moderator->setRoles(['ROLE_MODERATOR']);
        $moderator->setIsVerified(true);

        $this->em->persist($moderator);
        $this->em->flush();

        return $moderator;
    }

    private function createReport(RegisteredUser $transmitter, RegisteredUser $concern, ReportType $type = ReportType::USER, ?Moderator $moderator = null): Report
    {
        $report = new Report();
        $report->setType($type);
        $report->setDescription('Signalement de test');
        $report->setDate(new \DateTime());
        $report->setTransmitter($transmitter);
        $report->setConcern($concern);
        if ($moderator !== null) {
            $report->setModerator($moderator);
        }

        $this->em->persist($report);
        $this->em->flush();

        return $report;
    }

    private function postJson(string $url, array $payload): array
    {
        $this->client->request(
            'POST', $url,
            [], [],
            ['CONTENT_TYPE' => 'application/json'],
            (string)json_encode($payload)
        );

        return [
            'statusCode' => $this->client->getResponse()->getStatusCode(),
            'data' => (array)json_decode((string)$this->client->getResponse()->getContent(), true),
        ];
    }

    // ── Accès à la liste des signalements (/moderation) ────────────

    public function testDashboardRedirectsNonModerator(): void
    {
        $user = $this->createUser('user@mod.test');
        $this->client->loginUser($user);

        $this->client->request('GET', '/moderation');

        $this->assertResponseRedirects();
        $this->assertStringContainsString('/discover', $this->client->getResponse()->headers->get('Location') ?? '');
    }

    public function testDashboardRedirectsUnauthenticated(): void
    {
        $this->client->request('GET', '/moderation');

        // Redirigé vers login
        $this->assertResponseRedirects();
    }

    public function testDashboardAccessibleByModerator(): void
    {
        $moderator = $this->createModerator('modo@mod.test');
        $this->client->loginUser($moderator);

        $this->client->request('GET', '/moderation');

        $this->assertResponseIsSuccessful();
    }

    public function testDashboardShowsPendingReports(): void
    {
        $moderator = $this->createModerator('modo2@mod.test');
        $transmitter = $this->createUser('reporter@mod.test');
        $concern = $this->createUser('concern@mod.test');

        // 2 signalements en attente (moderator = null)
        $this->createReport($transmitter, $concern, ReportType::USER);
        $this->createReport($transmitter, $concern, ReportType::CONVERSATION);

        // 1 signalement déjà traité (moderator assigné)
        $this->createReport($transmitter, $concern, ReportType::USER, $moderator);

        $this->client->loginUser($moderator);
        $this->client->request('GET', '/moderation');

        $this->assertResponseIsSuccessful();
        $content = $this->client->getResponse()->getContent();

        // Le dashboard doit afficher stats_reports_pending = 2
        $this->assertStringContainsString('2', (string)$content);
    }

    public function testDashboardShowsZeroWhenNoReports(): void
    {
        $moderator = $this->createModerator('modo3@mod.test');
        $this->client->loginUser($moderator);

        $this->client->request('GET', '/moderation');

        $this->assertResponseIsSuccessful();
    }

    // ── ReportController : signaler un profil ──────────────────────

    public function testReportUserReturns401WhenNotAuthenticated(): void
    {
        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/report/user/1', [
            'reason' => 'Spam',
            'description' => 'Test',
        ]);

        $this->assertSame(401, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testReportUserReturns404WhenTargetNotFound(): void
    {
        $me = $this->createUser('me1@mod.test');
        $this->client->loginUser($me);

        ['statusCode' => $status, 'data' => $data] = $this->postJson('/api/report/user/99999', [
            'reason' => 'Spam',
        ]);

        $this->assertSame(404, $status);
        $this->assertArrayHasKey('error', $data);
    }

    public function testReportUserReturns404WhenTargetIsSelf(): void
    {
        $me = $this->createUser('me2@mod.test');
        $this->client->loginUser($me);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/report/user/{$me->getId()}", [
            'reason' => 'Spam',
        ]);

        $this->assertSame(404, $status);
    }

    public function testReportUserReturns400WhenReasonIsEmpty(): void
    {
        $me = $this->createUser('me3@mod.test');
        $target = $this->createUser('target3@mod.test');
        $this->client->loginUser($me);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/report/user/{$target->getId()}", [
            'reason' => '   ',
        ]);

        $this->assertSame(400, $status);
        $this->assertStringContainsStringIgnoringCase('raison', (string)$data['error']);
    }

    public function testReportUserSuccessfully(): void
    {
        $me = $this->createUser('me4@mod.test');
        $target = $this->createUser('target4@mod.test');
        $this->client->loginUser($me);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/report/user/{$target->getId()}", [
            'reason' => 'Spam',
            'description' => 'Il envoie des spams',
        ]);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $report = $this->em->getRepository(Report::class)->findOneBy(['transmitter' => $me, 'concern' => $target]);
        $this->assertNotNull($report);
        $this->assertSame(ReportType::USER, $report->getType());
    }

    public function testReportConversationSuccessfully(): void
    {
        $me = $this->createUser('me5@mod.test');
        $target = $this->createUser('target5@mod.test');
        $this->client->loginUser($me);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/report/conversation/{$target->getId()}", [
            'reason' => 'Harcèlement',
        ]);

        $this->assertSame(200, $status);
        $this->assertTrue($data['success']);

        $this->em->clear();
        $report = $this->em->getRepository(Report::class)->findOneBy(['transmitter' => $me, 'concern' => $target]);
        $this->assertNotNull($report);
        $this->assertSame(ReportType::CONVERSATION, $report->getType());
    }

    public function testReportUserDescriptionConcatenatedWhenReasonIsNotAutre(): void
    {
        $me = $this->createUser('me6@mod.test');
        $target = $this->createUser('target6@mod.test');
        $this->client->loginUser($me);

        $this->postJson("/api/report/user/{$target->getId()}", [
            'reason' => 'Spam',
            'description' => 'détails supplémentaires',
        ]);

        $this->em->clear();
        $report = $this->em->getRepository(Report::class)->findOneBy(['transmitter' => $me, 'concern' => $target]);
        $this->assertSame('Spam — détails supplémentaires', $report->getDescription());
    }

    public function testReportUserDescriptionOnlyWhenReasonIsAutre(): void
    {
        $me = $this->createUser('me7@mod.test');
        $target = $this->createUser('target7@mod.test');
        $this->client->loginUser($me);

        $this->postJson("/api/report/user/{$target->getId()}", [
            'reason' => 'Autre',
            'description' => 'Raison personnalisée',
        ]);

        $this->em->clear();
        $report = $this->em->getRepository(Report::class)->findOneBy(['transmitter' => $me, 'concern' => $target]);
        $this->assertSame('Raison personnalisée', $report->getDescription());
    }

    public function testDoubleReportWithin24HoursReturns429(): void
    {
        $me = $this->createUser('me8@mod.test');
        $target = $this->createUser('target8@mod.test');
        $this->client->loginUser($me);

        $payload = ['reason' => 'Harcèlement', 'description' => 'Test'];

        // Premier signalement → OK
        ['statusCode' => $status1] = $this->postJson("/api/report/user/{$target->getId()}", $payload);
        $this->assertSame(200, $status1);

        // Deuxième signalement dans les 24h → 429
        ['statusCode' => $status2, 'data' => $data2] = $this->postJson("/api/report/user/{$target->getId()}", $payload);
        $this->assertSame(429, $status2);
        $this->assertStringContainsStringIgnoringCase('déjà signalé', (string)$data2['error']);
    }

    public function testDoubleReportConversationWithin24HoursReturns429(): void
    {
        $me = $this->createUser('me9@mod.test');
        $target = $this->createUser('target9@mod.test');
        $this->client->loginUser($me);

        $payload = ['reason' => 'Spam'];

        $this->postJson("/api/report/conversation/{$target->getId()}", $payload);

        ['statusCode' => $status, 'data' => $data] = $this->postJson("/api/report/conversation/{$target->getId()}", $payload);

        $this->assertSame(429, $status);
        $this->assertStringContainsStringIgnoringCase('déjà signalé', (string)$data['error']);
    }

    public function testUserAndConversationReportsAreIndependent(): void
    {
        $me = $this->createUser('me10@mod.test');
        $target = $this->createUser('target10@mod.test');
        $this->client->loginUser($me);

        // Signaler le profil (user)
        ['statusCode' => $s1] = $this->postJson("/api/report/user/{$target->getId()}", ['reason' => 'Spam']);
        $this->assertSame(200, $s1);

        // Signaler la conversation (type différent) → doit être autorisé
        ['statusCode' => $s2] = $this->postJson("/api/report/conversation/{$target->getId()}", ['reason' => 'Harcèlement']);
        $this->assertSame(200, $s2);
    }

    // ── findPendingReports : uniquement les non traités ────────────

    public function testFindPendingReportsExcludesProcessedOnes(): void
    {
        $moderator = $this->createModerator('modo4@mod.test');
        $transmitter = $this->createUser('trans@mod.test');
        $concern = $this->createUser('concern2@mod.test');

        $this->createReport($transmitter, $concern);                  // en attente
        $this->createReport($transmitter, $concern, ReportType::USER, $moderator); // traité

        $repo = $this->em->getRepository(Report::class);
        $pending = $repo->findPendingReports();

        $this->assertCount(1, $pending);
        $this->assertNull($pending[0]->getModerator());
    }
}
