<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\ConversationRepository;
use App\Repository\NotificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class NotificationController extends AbstractController
{
    #[Route('/notifications', name: 'app_notifications')]
    public function index(NotificationRepository $repo): Response
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        $pref  = $me->getPreference();
        $all   = $repo->findForUser($me);

        $notifications = array_filter($all, function ($n) use ($pref) {
            if (!$pref) return true;
            return match ($n->getType()) {
                'like'    => $pref->isNotifLike(),
                'match'   => $pref->isNotifMatch(),
                'message' => $pref->isNotifMessage(),
                default   => true,
            };
        });

        return $this->render('notifications/index.html.twig', [
            'notifications' => array_values($notifications),
            'user'          => $me,
        ]);
    }

    // ── Routes statiques ────────────────────────────────────────

    #[Route('/api/notifications/unread-count', name: 'api_notifications_unread_count')]
    public function unreadCount(NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['count' => 0]);
        }

        return $this->json(['count' => $repo->countUnread($me)]);
    }

    #[Route('/api/notifications/list', name: 'api_notifications_list', methods: ['GET'])]
    public function apiList(Request $request, NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) return $this->json([], 401);

        $afterId = (int) $request->query->get('after', 0);
        $notifs  = $repo->findForUserAfterId($me, $afterId);

        return $this->json(array_map(fn($n) => [
            'id'      => $n->getId(),
            'type'    => $n->getType(),
            'message' => $n->getMessage(),
            'isRead'  => $n->isRead(),
            'link'    => $n->getLink(),
            'date'    => $n->getCreatedAt()->format('U'),
        ], $notifs));
    }

    #[Route('/api/notifications/mark-all-read', name: 'api_notifications_mark_all_read', methods: ['POST'])]
    public function markAllRead(NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $repo->markAllReadForUser($me);

        return $this->json(['success' => true]);
    }

    #[Route('/api/messages/unread-count', name: 'api_messages_unread_count')]
    public function unreadMessages(ConversationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['count' => 0]);
        }

        return $this->json(['count' => $repo->countUnreadMessages($me)]);
    }

    // ── Routes avec paramètres ───────────────────────────────────

    #[Route('/api/notifications/{id}/read', name: 'api_notification_read', methods: ['POST'])]
    public function markRead(int $id, NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me    = $this->getUser();
        $notif = $repo->find($id);

        if (!$notif || $notif->getRecipient() !== $me) {
            return $this->json(['error' => 'Non trouvé'], 404);
        }

        $notif->setIsRead(true);
        $repo->getEntityManager()->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/api/notifications/{id}/delete', name: 'api_notification_delete', methods: ['POST'])]
    public function delete(int $id, NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me    = $this->getUser();
        $notif = $repo->find($id);

        if (!$notif || $notif->getRecipient() !== $me) {
            return $this->json(['error' => 'Non trouvé'], 404);
        }

        $em = $repo->getEntityManager();
        $em->remove($notif);
        $em->flush();

        return $this->json(['success' => true]);
    }
}
