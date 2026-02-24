<?php

namespace App\Controller;

use App\Repository\InteractionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LikesController extends AbstractController
{
    #[Route('/likes', name: 'app_likes')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_likes_given');

    }

    #[Route('/likes/given', name: 'app_likes_given')]
    public function given(InteractionRepository $interactionRepository): Response
    {
        $user = $this->getUser();
        $likedProfiles = $interactionRepository->findLikedByUser($user);

        return $this->render('likes/given.html.twig', [
            'user' => $user,
            'profiles' => $likedProfiles,
        ]);
    }

    #[Route('/likes/received', name: 'app_likes_received')]
    public function received(InteractionRepository $interactionRepository): Response
    {
        $user = $this->getUser();
        $interestedProfiles = $interactionRepository->findUsersWhoLiked($user);

        return $this->render('likes/received.html.twig', [
            'user' => $user,
            'profiles' => $interestedProfiles,
        ]);
    }


    #[Route('/likes/passed', name: 'app_likes_passed')]
    public function passed(InteractionRepository $interactionRepository): Response
    {
        $user = $this->getUser();
        $passedProfiles = $interactionRepository->findPassedByUser($user);

        return $this->render('likes/passed.html.twig', [
            'user' => $user,
            'profiles' => $passedProfiles,
        ]);
    }

}
