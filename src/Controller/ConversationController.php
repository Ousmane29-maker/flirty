<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\MutualLikeRepository;
use App\Enum\InteractionType;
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

        // Tous mes MutualLikes (dans les deux sens)
        $mutualLikes = $mutualLikeRepo->createQueryBuilder('ml')
            ->where('ml.user1 = :me OR ml.user2 = :me')
            ->setParameter('me', $user)
            ->getQuery()
            ->getResult();

        // Construire un Set des IDs matchés
        $matchedIds = [];
        foreach ($mutualLikes as $ml) {
            $matchedIds[] = ($ml->getUser1() === $user ? $ml->getUser2() : $ml->getUser1())->getId();
        }

        // Toutes mes conversations avec leurs messages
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

        return $this->render('conversations/index.html.twig', [
            'user' => $user,
            'matches' => $matches,
            'pending' => $pending,
        ]);
    }
}
