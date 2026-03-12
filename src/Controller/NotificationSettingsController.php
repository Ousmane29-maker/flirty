<?php

namespace App\Controller;

use App\Entity\Preference;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class NotificationSettingsController extends AbstractController
{
    #[Route('/notifications/settings', name: 'app_notification_settings')]
    public function index(EntityManagerInterface $em): Response
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        $pref = $me->getPreference();
        if (!$pref) {
            $pref = new Preference();
            $pref->setUser($me);
            $em->persist($pref);
            $em->flush();
        }

        return $this->render('notifications/settings.html.twig', [
            'user' => $me,
            'pref' => $pref,
        ]);
    }

    #[Route('/api/notifications/settings', name: 'api_notification_settings_save', methods: ['POST'])]
    public function save(Request $request, EntityManagerInterface $em): JsonResponse
    {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $pref = $me->getPreference();
        if (!$pref) {
            $pref = new Preference();
            $pref->setUser($me);
            $em->persist($pref);
        }

        $data = json_decode($request->getContent(), true);
        $bool = fn($key) => isset($data[$key]) ? (bool)$data[$key] : true;

        $pref->setNotifMatch($bool('notifMatch'));
        $pref->setNotifMessage($bool('notifMessage'));
        $pref->setNotifLike($bool('notifLike'));

        $em->flush();

        return $this->json(['success' => true]);
    }
}
