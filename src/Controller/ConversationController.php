<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\InteractionRepository;
use App\Enum\InteractionType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ConversationController extends AbstractController
{
    #[Route('/conversations', name: 'app_conversations')]
    public function index(
        ConversationRepository $conversationRepo,
        InteractionRepository $interactionRepo,
        EntityManagerInterface $em
    ): Response {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        // Toutes les conversations où je suis user1 ou user2
        $allConversations = $conversationRepo->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')
            ->addSelect('m')
            ->where('c.user1 = :user OR c.user2 = :user')
            ->setParameter('user', $user)
            ->orderBy('m.sendingDate', 'DESC')
            ->getQuery()
            ->getResult();

        // IDs des users que j'ai likés
        $myLikes = $interactionRepo->createQueryBuilder('i')
            ->select('IDENTITY(i.toUser)')
            ->where('i.fromUser = :user AND i.type = :like')
            ->setParameter('user', $user)
            ->setParameter('like', InteractionType::LIKE)
            ->getQuery()
            ->getSingleColumnResult();

        // IDs des users qui m'ont liké
        $likedMe = $interactionRepo->createQueryBuilder('i')
            ->select('IDENTITY(i.fromUser)')
            ->where('i.toUser = :user AND i.type = :like')
            ->setParameter('user', $user)
            ->setParameter('like', InteractionType::LIKE)
            ->getQuery()
            ->getSingleColumnResult();

        $matches  = [];
        $pending  = [];

        foreach ($allConversations as $conv) {
            $other       = $conv->getUser1() === $user ? $conv->getUser2() : $conv->getUser1();
            $otherId     = $other->getId();
            $isMutual    = in_array($otherId, $myLikes) && in_array($otherId, $likedMe);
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
