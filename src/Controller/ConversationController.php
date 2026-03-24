<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\MutualLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\NotificationService;

final class ConversationController extends AbstractController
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

    // Liste des conversations
    #[Route('/conversations', name: 'app_conversations')]
    public function index(
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo
    ): Response {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        [$matches, $pending, $blocked] = $this->buildLists($user, $conversationRepo, $mutualLikeRepo);

        return $this->render('messages/index.html.twig', [
            'user'    => $user,
            'matches' => $matches,
            'pending' => $pending,
            'blocked' => $blocked,
        ]);
    }

    // Affichage d'une conversation
    #[Route('/messages/{id}', name: 'app_conversation_show', requirements: ['id' => '\d+'])]
    public function show(
        int                    $id,
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo,
        EntityManagerInterface $em
    ): Response {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        $other = $em->getRepository(RegisteredUser::class)->find($id);
        if (!$other || $other === $user) {
            return $this->redirectToRoute('app_conversations');
        }

        $conversation = $conversationRepo->findOneBy(['user1' => $user,  'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $user]);

        $isMutual = (bool)(
            $mutualLikeRepo->findOneBy(['user1' => $user,  'user2' => $other]) ||
            $mutualLikeRepo->findOneBy(['user1' => $other, 'user2' => $user])
        );

        if (!$conversation && !$isMutual) {
            $this->addFlash('danger', 'Vous devez matcher pour démarrer une conversation.');
            return $this->redirectToRoute('app_conversations');
        }

        if (!$conversation) {
            $conversation = new Conversation();
            $conversation->setUser1($user);
            $conversation->setUser2($other);
            $em->persist($conversation);
            $em->flush();
        }

        $messages = $em->createQueryBuilder()
            ->select('m')
            ->from(Message::class, 'm')
            ->where('m.conversation = :conv')
            ->setParameter('conv', $conversation)
            ->orderBy('m.sendingDate', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($messages as $msg) {
            if ($msg->getAuthor() !== $user && !$msg->isRead()) {
                $msg->setIsRead(true);
            }
        }
        $em->flush();

        [$matches, $pending, $blocked] = $this->buildLists($user, $conversationRepo, $mutualLikeRepo);

        return $this->render('messages/show.html.twig', [
            'user'         => $user,
            'other'        => $other,
            'conversation' => $conversation,
            'messages'     => $messages,
            'isMutual'     => $isMutual,
            'matches'      => $matches,
            'pending'      => $pending,
            'blocked'      => $blocked,
            'blockedBy'    => $conversation?->getBlockedBy(),
        ]);
    }

    // Envoi d'un message (POST JSON)
    #[Route('/messages/{id}/send', name: 'app_message_send', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function send(
        int                    $id,
        Request                $request,
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo,
        EntityManagerInterface $em,
        MailerInterface        $mailer,
        NotificationService    $notificationService
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $other = $em->getRepository(RegisteredUser::class)->find($id);
        if (!$other) {
            return $this->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $data    = json_decode($request->getContent(), true);
        $content = trim((string)($data['message'] ?? ''));

        if ($content === '') {
            return $this->json(['error' => 'Message vide'], 400);
        }
        if (mb_strlen($content) > 1000) {
            return $this->json(['error' => 'Message trop long (max 1000 caractères)'], 400);
        }
        if (preg_match('/https?:\/\/|www\./i', $content)) {
            return $this->json(['error' => 'Les liens ne sont pas autorisés'], 400);
        }

        $isMutual = $mutualLikeRepo->findOneBy(['user1' => $me,    'user2' => $other])
            || $mutualLikeRepo->findOneBy(['user1' => $other, 'user2' => $me]);

        $conversation = $conversationRepo->findOneBy(['user1' => $me,    'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $me]);

        if ($conversation && $conversation->isBlocked()) {
            return $this->json(['error' => 'Cette conversation est bloquée'], 403);
        }

        if (!$conversation && !$isMutual) {
            return $this->json(['error' => 'Accès non autorisé'], 403);
        }
        if (!$conversation) {
            return $this->json(['error' => 'Conversation introuvable'], 404);
        }

        if (!$isMutual) {
            $count = $em->createQueryBuilder()
                ->select('COUNT(m.id)')
                ->from(Message::class, 'm')
                ->where('m.conversation = :conv')
                ->setParameter('conv', $conversation)
                ->getQuery()
                ->getSingleScalarResult();

            if ($count > 0) {
                return $this->json(['error' => 'Un seul message avant un match'], 403);
            }
        }

        $message = new Message();
        $message->setConversation($conversation);
        $message->setAuthor($me);
        $message->setContenu($content);

        $date = new \DateTime();
        $date->setTimezone(new \DateTimeZone('Europe/Paris')); // static timezone(Europe), to make dynamic later...
        $message->setSendingDate($date);

        $em->persist($message);
        $em->flush();

        // Notification message
        $notificationService->notifyMessage($me, $other);
        $this->sendMessageEmail($me, $other, $content, $mailer);

        return $this->json([
            'success'     => true,
            'id'          => $message->getId(),
            'content'     => $content,
            'sendingDate' => $message->getSendingDate()->format('H:i'),
            'authorId'    => $me->getId(),
        ]);
    }

    #[Route('/messages/{id}/block', name: 'app_conversation_block', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function block(
        int                    $id,
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo,
        EntityManagerInterface $em
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $other = $em->getRepository(RegisteredUser::class)->find($id);
        if (!$other) {
            return $this->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $conversation = $conversationRepo->findOneBy(['user1' => $me,    'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $me]);

        if (!$conversation) {
            return $this->json(['error' => 'Conversation introuvable'], 404);
        }

        if ($conversation->isBlocked()) {
            return $this->json(['error' => 'Déjà bloquée'], 400);
        }

        $conversation->setBlockedBy($me);
        $em->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/messages/{id}/unblock', name: 'app_conversation_unblock', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function unblock(
        int                    $id,
        ConversationRepository $conversationRepo,
        EntityManagerInterface $em
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $other = $em->getRepository(RegisteredUser::class)->find($id);
        if (!$other) {
            return $this->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $conversation = $conversationRepo->findOneBy(['user1' => $me,    'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $me]);

        if (!$conversation) {
            return $this->json(['error' => 'Conversation introuvable'], 404);
        }

        if ($conversation->getBlockedBy() !== $me) {
            return $this->json(['error' => 'Non autorisé'], 403);
        }

        $conversation->setBlockedBy(null);
        $em->flush();

        return $this->json(['success' => true]);
    }

    private function buildLists(RegisteredUser $user, ConversationRepository $conversationRepo, MutualLikeRepository   $mutualLikeRepo): array {
        $mutualLikes = $mutualLikeRepo->createQueryBuilder('ml')
            ->where('ml.user1 = :me OR ml.user2 = :me')
            ->setParameter('me', $user)
            ->getQuery()
            ->getResult();

        $matchedIds = [];
        foreach ($mutualLikes as $ml) {
            $matchedIds[] = ($ml->getUser1() === $user ? $ml->getUser2() : $ml->getUser1())->getId();
        }

        $allConversations = $conversationRepo->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')
            ->addSelect('m')
            ->where('c.user1 = :me OR c.user2 = :me')
            ->setParameter('me', $user)
            ->orderBy('m.sendingDate', 'ASC') // ASC
            ->getQuery()
            ->getResult();

        $matches = [];
        $pending = [];
        $blocked = [];
        $sortByDate = fn($a, $b) => ($b['lastDate'] ?? new \DateTime('@0')) <=> ($a['lastDate'] ?? new \DateTime('@0'));

        foreach ($allConversations as $conv) {
            $other       = $conv->getUser1() === $user ? $conv->getUser2() : $conv->getUser1();
            $isMutual    = in_array($other->getId(), $matchedIds);
            $lastMessage = $conv->getMessages()->last() ?: null;

            // Compter les messages non lus
            $unreadCount = $conv->getMessages()->filter(
                fn($m) => $m->getAuthor() !== $user && !$m->isRead()
            )->count();

            $entry = [
                'conversation' => $conv,
                'other'        => $other,
                'lastMessage'  => $lastMessage,
                'isMutual'     => $isMutual,
                'isAuthor'     => $lastMessage && $lastMessage->getAuthor() === $user,
                'lastDate'     => $lastMessage ? $lastMessage->getSendingDate() : null,
                'unreadCount'  => $unreadCount,
                'blockedBy'    => $conv->getBlockedBy(),
            ];

            // Conversations bloquées → groupe séparé, retirées de matches/pending
            if ($conv->isBlocked()) {
                $blocked[] = $entry;
            } elseif ($isMutual) {
                $matches[] = $entry;
            } else {
                $pending[] = $entry;
            }
        }

        usort($matches, $sortByDate);
        usort($pending,  $sortByDate);
        usort($blocked,  $sortByDate);

        return [$matches, $pending, $blocked];
    }

    #[Route('/messages/{id}/partial', name: 'app_conversation_partial', requirements: ['id' => '\d+'])]
    public function partial(
        int                    $id,
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo,
        EntityManagerInterface $em
    ): Response {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $other = $em->getRepository(RegisteredUser::class)->find($id);
        if (!$other || $other === $user) {
            return $this->json(['error' => 'Introuvable'], 404);
        }

        $conversation = $conversationRepo->findOneBy(['user1' => $user,  'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $user]);

        $isMutual = (bool)(
            $mutualLikeRepo->findOneBy(['user1' => $user,  'user2' => $other]) ||
            $mutualLikeRepo->findOneBy(['user1' => $other, 'user2' => $user])
        );

        if (!$conversation && !$isMutual) {
            return $this->json(['error' => 'Accès refusé'], 403);
        }

        if (!$conversation) {
            $conversation = new Conversation();
            $conversation->setUser1($user);
            $conversation->setUser2($other);
            $em->persist($conversation);
            $em->flush();
        }

        $messages = $em->createQueryBuilder()
            ->select('m')
            ->from(Message::class, 'm')
            ->where('m.conversation = :conv')
            ->setParameter('conv', $conversation)
            ->orderBy('m.sendingDate', 'ASC')
            ->getQuery()
            ->getResult();

        foreach ($messages as $msg) {
            if ($msg->getAuthor() !== $user && !$msg->isRead()) {
                $msg->setIsRead(true);
            }
        }
        $em->flush();

        $canSend = $isMutual || count($messages) === 0;

        return $this->render('messages/_chat_window.html.twig', [
            'user'         => $user,
            'other'        => $other,
            'conversation' => $conversation,
            'messages'     => $messages,
            'isMutual'     => $isMutual,
            'canSend'      => $canSend,
            'blockedBy'    => $conversation?->getBlockedBy(),
        ]);
    }
}
