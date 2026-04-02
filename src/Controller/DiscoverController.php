<?php

namespace App\Controller;

use App\Repository\InteractionRepository;
use App\Repository\RegisteredUserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\RegisteredUser ;
use Symfony\Component\HttpFoundation\Request;


final class DiscoverController extends AbstractController
{
    #[Route('/discover', name: 'app_discover')]
    public function index(Request $request, RegisteredUserRepository $userRepository): Response {
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->redirectToRoute('app_login');
        }

        $profileIncomplete = !$user->getBirthDate()
            || !$user->getGender()
            || !$user->getCity()
            || !$user->getZipCode();

        if ($profileIncomplete) {
            return $this->render('discover/index.html.twig', [
                'user'              => $user,
                'profiles'          => [],
                'hasMoreInDatabase' => false,
                'profileIncomplete' => true,
                'activeFilters'     => [],
                'defaultFilters'    => [],
            ]);
        }

        $pref = $user->getPreference();

        // Lire les filtres GET, fallback sur les préférences en base
        $activeFilters = [
            'ageMin'      => $request->query->getInt('ageMin',      $pref?->getAgeMin() ?? 18),
            'ageMax'      => $request->query->getInt('ageMax',      $pref?->getAgeMax() ?? 99),
            'distanceMax' => $request->query->getInt('distanceMax', $pref?->getDistanceMax() ?? 100),
            'genderType'  => $request->query->get('genderType',    $pref?->getGenderType()?->value),
        ];

        $defaultFilters = [
            'ageMin'      => $pref?->getAgeMin() ?? 18,
            'ageMax'      => $pref?->getAgeMax() ?? 99,
            'distanceMax' => $pref?->getDistanceMax() ?? 100,
            'genderType'  => $pref?->getGenderType()?->value,
        ];

        // Passer les filtres actifs à findRecommendations
        $nbProfiles = 10;
        $allProfilesFound = $userRepository->findRecommendations(
            $user,
            $nbProfiles + 1,
            $activeFilters
        );

        $profiles          = array_slice($allProfilesFound, 0, $nbProfiles);
        $hasMoreInDatabase = count($allProfilesFound) > $nbProfiles;

        return $this->render('discover/index.html.twig', [
            'user'              => $user,
            'profiles'          => $profiles,
            'hasMoreInDatabase' => $hasMoreInDatabase,
            'profileIncomplete' => false,
            'activeFilters'     => $activeFilters,
            'defaultFilters'    => $defaultFilters,
        ]);
    }

    #[Route('/discover/reset-filters', name: 'app_discover_reset_filters', methods: ['POST'])]
    public function resetFilters(InteractionRepository $interactionRepository): Response {
        /** @var RegisteredUser $user */
        $user = $this->getUser();
        if (!$user instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $interactionRepository->resetPassedByUser($user);

        return $this->json(['success' => true]);
    }

}
