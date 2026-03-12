<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\NotificationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NotificationController extends AbstractController
{
    /**
     * Page liste des notifications (marque tout comme lu à l'ouverture).
     */
    #[Route('/notifications', name: 'app_notifications')]
    public function index(NotificationRepository $repo): Response
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        $notifications = $repo->findForUser($me);

        // Marquer tout comme lu dès qu'on ouvre la page
        $repo->markAllReadForUser($me);

        return $this->render('notifications/index.html.twig', [
            'notifications' => $notifications,
            'user'          => $me,
        ]);
    }

    /**
     * API JSON → nombre de notifications non lues (pour le badge navbar).
     */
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

    /**
     * Marquer une notification comme lue (appelé au clic sur un item).
     */
    #[Route('/api/notifications/{id}/read', name: 'api_notification_read', methods: ['POST'])]
    public function markRead(int $id, NotificationRepository $repo): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me   = $this->getUser();
        $notif = $repo->find($id);

        if (!$notif || $notif->getRecipient() !== $me) {
            return $this->json(['error' => 'Non trouvé'], 404);
        }

        $notif->setIsRead(true);
        $repo->getEntityManager()->flush();

        return $this->json(['success' => true]);
    }
}
