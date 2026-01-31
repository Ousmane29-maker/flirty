<?php

namespace App\Controller;

use App\Entity\UnregisteredUser;
use App\Entity\User;
use App\Form\RegistrationFormType;
use Symfony\Component\Mailer\MailerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\VerifyEmail\Exception\VerifyEmailExceptionInterface;

class RegistrationController extends AbstractController
{
    public function __construct(/*private EmailVerifier $emailVerifier*/)
    {
    }

    #[Route('/register', name: 'app_register')]
    public function register(Request $request, UserPasswordHasherInterface $userPasswordHasher, EntityManagerInterface $entityManager, MailerInterface $mailer): Response
    {
        $user = new UnregisteredUser();
        $form = $this->createForm(RegistrationFormType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // encode the plain password
            $user->setPassword($userPasswordHasher->hashPassword($user, $plainPassword));

            $entityManager->persist($user);
            $entityManager->flush();

            // generate a signed url and email it to the user
            // $this->emailVerifier->sendEmailConfirmation('app_verify_email', $user,
            //     (new TemplatedEmail())
            //         ->from(new Address('flirty@alwaysdata.net', 'Flirty Mail Bot'))
            //         ->to((string)$user->getEmail())
            //         ->subject('Please Confirm your Email')
            //         ->htmlTemplate('registration/registration_confirmation.html.twig')
            // );

            // do anything else you need here, like send an email


            /** @var UploadedFile[] $identityDocuments */
            $identityDocuments = $form->get('identityDocuments')->getData();
            if ($identityDocuments) {
                $user->addIdentityDocuments($identityDocuments, $this->getParameter('uploads_directory'), $entityManager);
            }

            // ENVOI EMAIL DE CONFIRMATION
            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@flirty.fr', 'Flirty'))
                ->to($user->getEmail())
                ->subject('Votre inscription a bien été prise en compte')
                ->htmlTemplate('registration/registration_confirmation.html.twig');

            $mailer->send($email);

            $this->addFlash('success', 'Votre inscription a bien été prise en compte ! Un email de confirmation vous a été envoyé.');
            return $this->redirectToRoute('app_home_page');
        }

        return $this->render('registration/register.html.twig', [
            'registrationForm' => $form,
        ]);
    }


    #[Route('/verify/email', name: 'app_verify_email')]
    public function verifyUserEmail(Request $request, TranslatorInterface $translator): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        // validate email confirmation link, sets User::isVerified=true and persists
        try {
            /** @var User $user */
            $user = $this->getUser();
            //$this->emailVerifier->handleEmailConfirmation($request, $user);
        } catch (VerifyEmailExceptionInterface $exception) {
            $this->addFlash('verify_email_error', $translator->trans($exception->getReason(), [], 'VerifyEmailBundle'));

            return $this->redirectToRoute('app_register');
        }

        // @TODO Change the redirect on success and handle or remove the flash message in your templates
        $this->addFlash('success', 'Your email address has been verified.');

        return $this->redirectToRoute('app_register');
    }
}
