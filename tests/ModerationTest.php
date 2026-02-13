<?php

namespace App\Tests;

use App\Entity\User;
use App\Entity\UnregisteredUser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ModerationTest extends WebTestCase
{
    /**
     * TEST 1: Access to the Moderator Dashboard
     */
    public function testModeratorRedirectToDashboard(): void
    {
        $client = static::createClient();
        $moderator = $this->createAndPersistModerator();

        // Simulate moderator login
        $client->loginUser($moderator);
        
        // Request the moderation dashboard route
        $client->request('GET', '/moderation'); 
        
        // Assertions
        $this->assertResponseIsSuccessful();
        // Verify that the h1 tag contains the expected title
        $this->assertSelectorTextContains('h1', 'Tableau de modération');
    }

    /**
     * TEST 2: Validation Workflow for an UnregisteredUser (Approve)
     */
    public function testApproveUserWorkflow(): void
    {
        $client = static::createClient();
        $moderator = $this->createAndPersistModerator();
        $client->loginUser($moderator);

        $unregistered = $this->createUnregisteredUser();
        $unregisteredId = $unregistered->getId();
        $unregisteredEmail = $unregistered->getEmail();

        $client->request('POST', "/moderation/verifications/$unregisteredId/approve");

        $this->assertEmailCount(1); // Email sent after verification

        // Check redirection and follow
        $this->assertResponseRedirects('/moderation');
        $client->followRedirect();

        
        $em = static::getContainer()->get('doctrine')->getManager();
        
        // CRITICAL: Detach all objects from Doctrine's memory 
        // to force a real SQL query for the next check
        $em->clear(); 

        // Check UnregisteredUser is gone
        $oldUser = $em->getRepository(UnregisteredUser::class)->find($unregisteredId);
        $this->assertNull($oldUser, 'The UnregisteredUser should be removed.');


        // We search by email because it's the unique link between the two entities
        $registeredUser = $em->getRepository(User::class)->findOneBy(['email' => $unregisteredEmail]);
        
        $this->assertNotNull($registeredUser, 'The user should now exist in the registered User table.');
        $this->assertEquals($unregisteredEmail, $registeredUser->getEmail());
    }

   /**
     * TEST 3: Refusal Workflow (Reject)
     */
    public function testRejectUserWorkflow(): void
    {
        $client = static::createClient();
        $moderator = $this->createAndPersistModerator();
        $client->loginUser($moderator);

        $unregistered = $this->createUnregisteredUser();
        $unregisteredId = $unregistered->getId();
        $unregisteredEmail = $unregistered->getEmail();

        // Simulate filling the refusal reason in the POST request
        $client->request('POST', "/moderation/verifications/$unregisteredId/reject", [
            'reason' => 'Identity document is blurry.'
        ]);

        $this->assertEmailCount(1); // Email sent after verification

        $this->assertResponseRedirects('/moderation');
        $client->followRedirect();

        $em = static::getContainer()->get('doctrine')->getManager();
        $em->clear();

        // Verify user is deleted and NOT moved to registered table
        $this->assertNull($em->getRepository(UnregisteredUser::class)->find($unregisteredId));
        $this->assertNull($em->getRepository(User::class)->findOneBy(['email' => $unregisteredEmail]));
    
    }


    //  FACTORED HELPERS (PRIVATE METHODS) 

    /**
     * Creates or retrieves a Moderator for testing purposes
     */
    private function createAndPersistModerator(): User
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        
        // Check if the moderator already exists in the test database
        $moderator = $em->getRepository(User::class)->findOneBy(['email' => 'moderator@flirty.fr']);
        
        if (!$moderator) {
            $moderator = new User();
            $moderator->setEmail('moderator@flirty.fr');
            $moderator->setPseudo('Admin_' . uniqid());
            $moderator->setRoles(['ROLE_MODERATOR']);
            $moderator->setIsVerified(true);
            
            // Hash the password securely
            $hasher = static::getContainer()->get('security.user_password_hasher');
            $moderator->setPassword($hasher->hashPassword($moderator, 'adminFlirty'));

            $em->persist($moderator);
            $em->flush();
        }
        return $moderator;
    }

    /**
     * Creates a new UnregisteredUser with unique credentials
     */
    private function createUnregisteredUser(): UnregisteredUser
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        
        // Generate unique email and pseudo to prevent SQL integrity errors
        $uniqueId = uniqid();
        $email = "user_$uniqueId@flirty.fr";

        $user = new UnregisteredUser();
        $user->setEmail($email);
        $user->setPseudo('User_' . $uniqueId);
        $user->setPassword('password123');
        
        $em->persist($user);
        $em->flush();
        
        return $user;
    }
}