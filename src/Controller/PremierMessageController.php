<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Conversation;
use App\Entity\RegisteredUser;
use App\Repository\UserRepository;
use App\Repository\MessageRepository;
use App\Repository\ConversationRepository;
use App\Repository\InteractionRepository;
use App\Repository\MutualLikeRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;

class PremierMessageController extends AbstractController
{
    private function sendMessageEmail(RegisteredUser $fromUser, RegisteredUser $toUser, String $content, MailerInterface $mailer): void
    {
        $preference = $toUser->getPreference();

        if ($preference !== null && $preference->isMailNotification() && $preference->isNotifMessage()) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address('no-reply@appdating.com', 'Flirty'))
                    ->to($toUser->getEmail())
                    ->subject('Nouveau message reçu')
                    ->htmlTemplate('mail/new_message.html.twig')
                    ->context([
                        'sender' => $fromUser,
                        'recipient' => $toUser,
                        'content' => $content,
                    ]);

                $mailer->send($email);
            } catch (\Exception $e) {
                // Erreur d'envoi mail non bloquante
            }
        }
    }


    #[Route('/api/premier-message', name: 'api_premier_message', methods: ['POST'])]
    public function send(
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        InteractionRepository $interactionRepo,
        ConversationRepository $conversationRepo,
        MessageRepository $messageRepo,
        MutualLikeRepository $mutualLikeRepo,
        MailerInterface $mailer,
        NotificationService $notificationService
    ): JsonResponse {
        $sender = $this->getUser();
        if (!$sender) {
            return $this->json([
                'success' => false,
                'error' => 'Vous devez être connecté.'
            ], 401);
        }

        $data = json_decode($request->getContent(), true);

        $recipientId = $data['recipientId'] ?? null;
        $content = trim((string)($data['message'] ?? ''));

        if (!$recipientId) {
            return $this->json([
                'success' => false,
                'error' => 'Destinataire invalide.'
            ], 400);
        }

        if ($content === '') {
            return $this->json([
                'success' => false,
                'error' => 'Le message ne peut pas être vide.'
            ], 400);
        }

        if (mb_strlen($content) > 500) {
            return $this->json([
                'success' => false,
                'error' => 'Maximum 500 caractères.'
            ], 400);
        }

        // Interdiction des liens
        if (preg_match('/https?:\/\/|www\./i', $content)) {
            return $this->json([
                'success' => false,
                'error' => 'Les liens ne sont pas autorisés.'
            ], 400);
        }

        $recipient = $userRepo->find($recipientId);
        if (!$recipient || $recipient->getId() === $sender->getId()) {
            return $this->json([
                'success' => false,
                'error' => 'Action interdite.'
            ], 400);
        }


        $isMutual = $mutualLikeRepo->findMatchBetween($sender, $recipient) !== null;

        $conversation = $conversationRepo->findBetween($sender, $recipient);

       if (!$conversation) {
           $conversation = new Conversation();
           $conversation->setUser1($sender);
           $conversation->setUser2($recipient);
           $em->persist($conversation);
       }

        // Règle : un seul message avant match
        if (!$isMutual) {
            $count = $messageRepo->count([
                'conversation' => $conversation
            ]);

            if ($count > 0) {
                return $this->json([
                    'success' => false,
                    'error' => 'Vous ne pouvez envoyer qu’un seul message avant un match.'
                ], 403);
            }
        }

        //  Création message
        $message = new Message();
        $message->setConversation($conversation);
        $message->setAuthor($sender);
        $message->setContenu($content);
        $message->setSendingDate(new \DateTime());

        $em->persist($message);
        $em->flush();


        // Notification message
        $notificationService->notifyMessage($sender, $recipient);
        $this->sendMessageEmail($sender, $recipient, $content, $mailer);


        return $this->json([
            'success' => true,
            'message' => 'Message envoyé !'
        ]);
    }
}
