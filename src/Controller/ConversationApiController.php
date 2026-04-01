<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\MutualLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ConversationApiController extends AbstractController
{
    #[Route('/api/conversation/{id}/messages', name: 'api_conversation_messages', methods: ['GET'])]
    public function messages(
        int $id,
        Request $request,
        ConversationRepository $convRepo,
        EntityManagerInterface $em
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) return $this->json([], 401);

        $otherUser = $em->getReference(RegisteredUser::class, $id);
        $conv      = $convRepo->findBetween($me, $otherUser);

        if (!$conv) return $this->json([], 404);

        $afterId  = (int) $request->query->get('after', 0);
        $messages = array_filter(
            $conv->getMessages()->toArray(),
            fn($m) => $m->getId() > $afterId
        );

        usort($messages, fn($a, $b) => $a->getId() <=> $b->getId());

        foreach ($messages as $msg) {
            if ($msg->getAuthor()->getId() !== $me->getId() && !$msg->isRead()) {
                $msg->setIsRead(true);
            }
        }
        $em->flush();

        return $this->json(array_values(array_map(fn($m) => [
            'id'      => $m->getId(),
            'contenu' => htmlspecialchars($m->getContenu(), ENT_QUOTES),
            'time'    => $m->getSendingDate()->format('H:i'),
            'isMe'    => $m->getAuthor()->getId() === $me->getId(),
        ], $messages)));
    }

    #[Route('/api/conversations/summary', name: 'api_conversations_summary', methods: ['GET'])]
    public function summary(
        ConversationRepository $convRepo,
        MutualLikeRepository $mutualLikeRepo
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) return $this->json([], 401);

        $mutualLikes = $mutualLikeRepo->createQueryBuilder('ml')
            ->where('ml.user1 = :me OR ml.user2 = :me')
            ->setParameter('me', $me)
            ->getQuery()->getResult();

        $matchedIds = array_map(
            fn($ml) => ($ml->getUser1() === $me ? $ml->getUser2() : $ml->getUser1())->getId(),
            $mutualLikes
        );

        $convs = $convRepo->createQueryBuilder('c')
            ->leftJoin('c.messages', 'm')->addSelect('m')
            ->where('c.user1 = :me OR c.user2 = :me')
            ->andWhere('c.blockedBy IS NULL')
            ->setParameter('me', $me)
            ->getQuery()->getResult();

        $result = [];
        foreach ($convs as $conv) {
            $other = $conv->getUser1() === $me ? $conv->getUser2() : $conv->getUser1();
            if (!in_array($other->getId(), $matchedIds)) continue;

            $lastMessage = $conv->getMessages()->last() ?: null;
            $unread = $conv->getMessages()->filter(
                fn($m) => $m->getAuthor() !== $me && !$m->isRead()
            )->count();

            $result[] = [
                'otherId'     => $other->getId(),
                'unreadCount' => $unread,
                'preview'     => $lastMessage?->getContenu(),
                'time'        => $lastMessage?->getSendingDate()?->format('H:i'),
            ];
        }

        return $this->json($result);
    }
}
