<?php

namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Message;
use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\MutualLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MessageController extends AbstractController
{
    /**
     * Affiche la conversation avec un utilisateur donné.
     * Crée la conversation si elle n'existe pas encore.
     */
    #[Route('/messages/{id}', name: 'app_conversation_show', requirements: ['id' => '\d+'])]
    public function show(
        int $id,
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

        // Chercher une conversation existante
        $conversation = $conversationRepo->findOneBy(['user1' => $user,  'user2' => $other])
            ?? $conversationRepo->findOneBy(['user1' => $other, 'user2' => $user]);

        // Vérifier si c'est un match mutuel
        $isMutual = (bool)(
            $mutualLikeRepo->findOneBy(['user1' => $user,  'user2' => $other]) ||
            $mutualLikeRepo->findOneBy(['user1' => $other, 'user2' => $user])
        );

        // Pas de conversation ET pas de match → accès interdit
        if (!$conversation && !$isMutual) {
            $this->addFlash('danger', 'Vous devez matcher pour démarrer une conversation.');
            return $this->redirectToRoute('app_conversations');
        }

        // Créer la conversation si match mutuel confirmé
        if (!$conversation) {
            $conversation = new Conversation();
            $conversation->setUser1($user);
            $conversation->setUser2($other);
            $em->persist($conversation);
            $em->flush();
        }

        // Messages triés par date
        $messages = $em->createQueryBuilder()
            ->select('m')
            ->from(Message::class, 'm')
            ->where('m.conversation = :conv')
            ->setParameter('conv', $conversation)
            ->orderBy('m.sendingDate', 'ASC')
            ->getQuery()
            ->getResult();

        // ── Sidebar : toutes les conversations de l'utilisateur ──
        [$matches, $pending] = ConversationController::buildConversationLists(
            $user,
            $conversationRepo,
            $mutualLikeRepo
        );

        return $this->render('messages/show.html.twig', [
            'user'         => $user,
            'other'        => $other,
            'conversation' => $conversation,
            'messages'     => $messages,
            'isMutual'     => $isMutual,
            'matches'      => $matches,
            'pending'      => $pending,
        ]);
    }

    /**
     * Envoie un message dans une conversation (POST JSON).
     */
    #[Route('/messages/{id}/send', name: 'app_message_send', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function send(
        int $id,
        Request $request,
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

        if (!$conversation && !$isMutual) {
            return $this->json(['error' => 'Accès non autorisé'], 403);
        }

        if (!$conversation) {
            return $this->json(['error' => 'Conversation introuvable'], 404);
        }

        // Sans match : limiter à 1 message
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
        $message->setSendingDate(new \DateTime());

        $em->persist($message);
        $em->flush();

        return $this->json([
            'success'     => true,
            'id'          => $message->getId(),
            'content'     => $content,
            'sendingDate' => $message->getSendingDate()->format('H:i'),
            'authorId'    => $me->getId(),
        ]);
    }
}
