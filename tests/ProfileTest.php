<?php

namespace App\Tests\Profile;

use App\Entity\RegisteredUser;
use App\Form\ProfileFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Form\FormFactoryInterface;

class ProfileTest extends KernelTestCase
{
    private FormFactoryInterface $formFactory;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();

        $container = static::getContainer();

        $this->formFactory = $container->get(FormFactoryInterface::class);
        $this->em = $container->get(EntityManagerInterface::class);

        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
    }

    public function test_profile_form_valid_data_updates_registered_user(): void
    {
        $user = new RegisteredUser();
        $user->setEmail('profile_' . uniqid() . '@example.com');
        $user->setPseudo('Profil' . uniqid());
        $user->setPassword('hashed_password');
        $user->setStatus('VALIDATED');
        $user->setIsVerified(true);

        $form = $this->formFactory->create(ProfileFormType::class, $user, ['csrf_protection' => false]);

        $form->submit([
            'birthDate' => '1998-05-10',
            'city' => 'Paris',
            'neighborhood' => 'Belleville',
            'presentation' => 'Bonjour, je suis sur Flirty !',
            'visible' => '1',
        ]);

        $this->assertTrue($form->isSynchronized(), 'Le formulaire doit être synchronisé');
        $this->assertTrue($form->isSubmitted(), 'Le formulaire doit être soumis');
        $this->assertTrue($form->isValid(), (string) $form->getErrors(true, false));

        $this->assertSame('Paris', $user->getCity());
        $this->assertSame('Belleville', $user->getNeighborhood());
        $this->assertSame('Bonjour, je suis sur Flirty !', $user->getPresentation());
        $this->assertTrue($user->isVisible());

        $this->assertNotNull($user->getBirthDate());
        $this->assertSame('1998-05-10', $user->getBirthDate()->format('Y-m-d'));
    }

    public function test_profile_form_rejects_invalid_city(): void
    {
        $user = new RegisteredUser();
        $user->setEmail('city_' . uniqid() . '@example.com');
        $user->setPseudo('City' . uniqid());
        $user->setPassword('hashed_password');
        $user->setStatus('VALIDATED');
        $user->setIsVerified(true);

        $form = $this->formFactory->create(ProfileFormType::class, $user, ['csrf_protection' => false]);

        $form->submit([
            'city' => 'Paris123',
        ]);

        $this->assertFalse($form->isValid());

        $this->assertGreaterThan(
            0,
            $form->get('city')->getErrors(true)->count(),
            'Le champ city doit avoir des erreurs'
        );
    }

    public function test_profile_form_rejects_too_young_birthdate(): void
    {
        $user = new RegisteredUser();
        $user->setEmail('birth_' . uniqid() . '@example.com');
        $user->setPseudo('Birth' . uniqid());
        $user->setPassword('hashed_password');
        $user->setStatus('VALIDATED');
        $user->setIsVerified(true);

        $tooYoung = (new \DateTimeImmutable('now'))->modify('-10 years')->format('Y-m-d');

        $form = $this->formFactory->create(ProfileFormType::class, $user, ['csrf_protection' => false]);

        $form->submit([
            'birthDate' => $tooYoung,
        ]);

        $this->assertFalse($form->isValid());

        $this->assertGreaterThan(
            0,
            $form->get('birthDate')->getErrors(true)->count(),
            'Le champ birthDate doit avoir des erreurs'
        );
    }

    public function test_profile_form_rejects_presentation_too_long(): void
    {
        $user = new RegisteredUser();
        $user->setEmail('bio_' . uniqid() . '@example.com');
        $user->setPseudo('Bio' . uniqid());
        $user->setPassword('hashed_password');
        $user->setStatus('VALIDATED');
        $user->setIsVerified(true);

        $form = $this->formFactory->create(ProfileFormType::class, $user, ['csrf_protection' => false]);

        $form->submit([
            'presentation' => str_repeat('a', 501),
        ]);

        $this->assertFalse($form->isValid());

        $this->assertGreaterThan(
            0,
            $form->get('presentation')->getErrors(true)->count(),
            'Le champ presentation doit avoir des erreurs'
        );
    }

    protected function tearDown(): void
    {
        parent::tearDown();
        $this->em->close();
    }
}
