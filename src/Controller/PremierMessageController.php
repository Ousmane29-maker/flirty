<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Conversation;
use App\Repository\UserRepository;
use App\Repository\MessageRepository;
use App\Repository\ConversationRepository;
use App\Repository\InteractionRepository;
use App\Repository\MutualLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mime\Address;

class PremierMessageController extends AbstractController
{
    #[Route('/api/premier-message', name: 'api_premier_message', methods: ['POST'])]
    public function send(
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        InteractionRepository $interactionRepo,
        ConversationRepository $conversationRepo,
        MessageRepository $messageRepo,
        MutualLikeRepository $mutualLikeRepo,
        MailerInterface $mailer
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


        // Vérifier mutual like
        $isMutual = false;

        // Conversation existante ?
   $conversation = $conversationRepo->findOneBy(['user1' => $sender, 'user2' => $recipient]);
   if (!$conversation) {
       $conversation = $conversationRepo->findOneBy(['user1' => $recipient, 'user2' => $sender]);
   }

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

        //  Email notification selon préférence
//         $preference = $recipient->getPreference();
//
//         if ($preference && $preference->isMailNotification()) {
//
//             $email = (new TemplatedEmail())
//                 ->from(new Address('no-reply@appdating.com', 'AppDating'))
//                 ->to($recipient->getEmail())
//                 ->subject('Nouveau message reçu')
//                 ->htmlTemplate('mail/new_message.html.twig')
//                 ->context([
//                     'sender' => $sender,
//                     'recipient' => $recipient,
//                     'content' => $content
//                 ]);
//
//             $mailer->send($email);
//         }
//
        return $this->json([
            'success' => true,
            'message' => 'Message envoyé !'
        ]);
    }
}
