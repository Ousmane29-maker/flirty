<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\InteractionRepository;
use App\Repository\RegisteredUserRepository;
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
    public function given(InteractionRepository $interactionRepository, RegisteredUserRepository $userRepository): Response
    {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        $likedProfiles = $interactionRepository->findLikedByUser($user);

        // Calculer la distance pour chaque profil liké
        $distances = [];
        foreach ($likedProfiles as $interaction) {
            $profile = $interaction->getToUser();
            $distances[$profile->getId()] = $userRepository->getDistance(
                $user->getLatitude(),
                $user->getLongitude(),
                $profile->getLatitude(),
                $profile->getLongitude()
            );
        }

        return $this->render('likes/given.html.twig', [
            'user' => $user,
            'profiles' => $likedProfiles,
            'distances' => $distances,
        ]);
    }

    #[Route('/likes/received', name: 'app_likes_received')]
    public function received(InteractionRepository $interactionRepository, RegisteredUserRepository $userRepository): Response
    {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        $interestedProfiles = $interactionRepository->findUsersWhoLiked($user);

        $distances = [];
        foreach ($interestedProfiles as $interaction) {
            $profile = $interaction->getFromUser();
            $distances[$profile->getId()] = $userRepository->getDistance(
                $user->getLatitude(),
                $user->getLongitude(),
                $profile->getLatitude(),
                $profile->getLongitude()
            );
        }

        return $this->render('likes/received.html.twig', [
            'user' => $user,
            'profiles' => $interestedProfiles,
            'distances' => $distances,
        ]);
    }

    #[Route('/likes/passed', name: 'app_likes_passed')]
    public function passed(InteractionRepository $interactionRepository, RegisteredUserRepository $userRepository): Response
    {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        $passedProfiles = $interactionRepository->findPassedByUser($user);

        $distances = [];
        foreach ($passedProfiles as $interaction) {
            $profile = $interaction->getToUser();
            $distances[$profile->getId()] = $userRepository->getDistance(
                $user->getLatitude(),
                $user->getLongitude(),
                $profile->getLatitude(),
                $profile->getLongitude()
            );
        }

        return $this->render('likes/passed.html.twig', [
            'user' => $user,
            'profiles' => $passedProfiles,
            'distances' => $distances,
        ]);
    }
}
