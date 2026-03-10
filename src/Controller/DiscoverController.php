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
        $nbProfiles = 10 ;
        $allProfilesFound = $userRepository->findRecommendations($user, $nbProfiles+1);

        // On ne donne que les 20 premiers à la vue pour la pile de cartes
        $profiles = array_slice($allProfilesFound, 0, $nbProfiles);

        // est-ce qu'on en a trouvé un 21ème ?
        $hasMoreInDatabase = count($allProfilesFound) > $nbProfiles;
        return $this->render('discover/index.html.twig', [
            'user' => $user,
            'profiles' => $profiles,
            'controller_name' => 'DiscoverController',
            'hasMoreInDatabase' => $hasMoreInDatabase,
        ]);
    }

}
