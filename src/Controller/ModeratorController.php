<?php

namespace App\Controller;

use App\Entity\UnregisteredUser;
use App\Repository\UnregisteredUserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;


class ModeratorController extends AbstractController
{

    #[Route('/moderation', name: 'moderation_dashboard')]
    public function dashboard(UnregisteredUserRepository $repository): Response
    {
        $users = $repository->findUsersWithDocuments();
        // Plus tard : appels Repository
        return $this->render('moderator/dashboard.html.twig', [
            'moderator' => [
                'name' => 'Modérateur',
                'email' => 'moderateur@example.com',
            ],
            'stats' => [
                'verifications_pending' => count($users),
                'reports_pending' => 'X',
            ],
            'users' => $users,
        ]);
    }
    /*
    #[Route('/moderation/verifications', name: 'moderation_verifications')]
    public function verifications(UnregisteredUserRepository $repository): Response
    {
        return $this->render('moderator/verifications.html.twig', [
            'users' => $repository->findUsersWithDocuments(),
        ]);
    }

    #[Route('/moderation/verifications/{id}', name: 'moderation_verification_show')]
    public function showVerification(
        UnregisteredUser $user
    ): Response
    {
        return $this->render('moderator/verification_show.html.twig', [
            'user' => $user,
            'documents' => $user->getDocuments(),
        ]);
    }
    */

    #[Route('/moderation/verifications/{id}/approve', name: 'moderation_verification_approve', methods: ['POST'])]
    public function approve(UnregisteredUser $user, UnregisteredUserRepository $repository, MailerInterface $mailer): Response
    {
        $repository->approveUser($user);

        $email = (new TemplatedEmail())
            ->from(new Address('no-reply@flirty.fr', 'Flirty'))
            ->to($user->getEmail())
            ->subject('Votre inscription a été validé')
            ->htmlTemplate('mail/validation_confirmation.html.twig')
            ->context([
                'user' => $user,
            ]);

        $mailer->send($email);

        $this->addFlash('success', 'Document traité et email envoyé.');

        return $this->redirectToRoute('moderation_dashboard');
    }


    #[Route('/moderation/verifications/{id}/reject', name: 'moderation_verification_reject', methods: ['POST'])]
    public function reject(UnregisteredUser $user, UnregisteredUserRepository $repository, MailerInterface $mailer, Request $request): Response
    {
        $reason = $request->request->get('reason', '');
        if (!$reason) {
            $this->addFlash('error', 'Le motif de refus est obligatoire.');
            return $this->redirectToRoute('moderation_dashboard');
        }

        // Supprimer l'utilisateur et ses documents
        $repository->deleteDocuments($user);

        // Envoyer un email
        $email = (new TemplatedEmail())
            ->from(new Address('no-reply@flirty.fr', 'Flirty'))
            ->to($user->getEmail())
            ->subject('Votre inscription a été refusé')
            ->htmlTemplate('mail/refusal_confirmation.html.twig')
            ->context([
                'user' => $user,
                'reason' => $reason,
            ]);

        $mailer->send($email);

        $this->addFlash('success', 'Document traité et email envoyé.');

        return $this->redirectToRoute('moderation_dashboard');
    }


}
