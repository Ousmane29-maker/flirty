<?php

namespace App\Controller;

use App\Entity\UnregisteredUser;
use App\Repository\UnregisteredUserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
        if (!$this->isGranted('ROLE_MODERATOR')) {
            return $this->redirectToRoute('app_discover');
        }

        $users = $repository->findUsersWithDocuments();
        // Plus tard : appels Repository
        return $this->render('moderator/dashboard.html.twig', [
            'moderator' => $this->getUser(),
            'stats' => [
                'verifications_pending' => count($users),
                'reports_pending' => 'X',
            ],
            'users' => $users,
        ]);
    }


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


    #[Route('/moderation/document/{filename}', name: 'view_document')]
    public function viewDocument(string $filename): BinaryFileResponse
    {
        $filename = basename($filename);

        $filePath = $this->getParameter('uploads_docs_dir').'/'.$filename;

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Fichier introuvable');
        }

        return new BinaryFileResponse($filePath);
    }

}
