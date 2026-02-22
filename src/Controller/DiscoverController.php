<?php

namespace App\Controller;

use App\Repository\RegisteredUserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\RegisteredUser ;
use App\Enum\Gender ;


final class DiscoverController extends AbstractController
{
    #[Route('/discover', name: 'app_discover')]
    public function index(RegisteredUserRepository $userRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }
        $profiles = $userRepository->findRecommendations($user);
        return $this->render('discover/index.html.twig', [
            'user' => $user,
            'profiles' => $profiles,
            'controller_name' => 'DiscoverController',
        ]);
    }

    #[Route('/discover/load-more', name: 'app_discover_load_more')]
    public function loadMore(RegisteredUserRepository $userRepository): Response
    {
        /** @var RegisteredUser $user */
        $user = $this->getUser();

        // On récupère 20 nouveaux profils
        $profiles = $userRepository->findRecommendations($user);

        // On renvoie un morceau de Twig (uniquement les cartes)
        return $this->render('discover/_cards.html.twig', [
            'profiles' => $profiles,
        ]);
    }
}
