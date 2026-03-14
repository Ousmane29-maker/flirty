<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\MutualLikeRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConversationController extends AbstractController
{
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

        [$matches, $pending] = self::buildConversationLists($user, $conversationRepo, $mutualLikeRepo);

        return $this->render('conversations/index.html.twig', [
            'user'    => $user,
            'matches' => $matches,
            'pending' => $pending,
        ]);
    }

    /**
     * Construit les listes matches/pending pour un utilisateur donné.
     * Utilisable depuis n'importe quel controller.
     * @return array{0: array, 1: array}  [$matches, $pending]
     */
    public static function buildConversationLists(
        RegisteredUser         $user,
        ConversationRepository $conversationRepo,
        MutualLikeRepository   $mutualLikeRepo
    ): array {
        // Tous les MutualLikes de l'utilisateur
        $mutualLikes = $mutualLikeRepo->createQueryBuilder('ml')
            ->where('ml.user1 = :me OR ml.user2 = :me')
            ->setParameter('me', $user)
            ->getQuery()
            ->getResult();

        $matchedIds = [];
        foreach ($mutualLikes as $ml) {
            $matchedIds[] = ($ml->getUser1() === $user ? $ml->getUser2() : $ml->getUser1())->getId();
        }

        // Toutes les conversations avec leurs messages
        $allConversations = $conversationRepo->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')
            ->addSelect('m')
            ->where('c.user1 = :me OR c.user2 = :me')
            ->setParameter('me', $user)
            ->orderBy('m.sendingDate', 'DESC')
            ->getQuery()
            ->getResult();

        $matches = [];
        $pending = [];

        foreach ($allConversations as $conv) {
            $other       = $conv->getUser1() === $user ? $conv->getUser2() : $conv->getUser1();
            $isMutual    = in_array($other->getId(), $matchedIds);
            $lastMessage = $conv->getMessages()->last() ?: null;

            $entry = [
                'conversation' => $conv,
                'other'        => $other,
                'lastMessage'  => $lastMessage,
                'isMutual'     => $isMutual,
                'isAuthor'     => $lastMessage && $lastMessage->getAuthor() === $user,
            ];

            if ($isMutual) {
                $matches[] = $entry;
            } else {
                $pending[] = $entry;
            }
        }

        return [$matches, $pending];
    }
}
