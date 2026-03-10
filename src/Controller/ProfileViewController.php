<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Repository\RegisteredUserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

class ProfileViewController extends AbstractController
{
    #[Route('/api/profile/{id}', name: 'api_profile_details', methods: ['GET'])]
    public function getProfileDetails(
        int $id,
        RegisteredUserRepository $userRepository
    ): JsonResponse {
        $profile = $userRepository->find($id);

        if (!$profile) {
            return new JsonResponse(['error' => 'Profil non trouvé'], 404);
        }

        // Récupérer l'utilisateur connecté pour calculer les correspondances
        /** @var RegisteredUser $currentUser */
        $currentUser = $this->getUser();

        if (!$currentUser) {
            return new JsonResponse(['error' => 'Non authentifié'], 401);
        }

        // Trier les photos (photo de profil en premier)
        $pictures = $profile->getPictures()->toArray();
        usort($pictures, function ($a, $b) {
            return $b->isProfilePicture() <=> $a->isProfilePicture();
        });

        // Calculer les centres d'intérêt communs
        $userInterests = $currentUser->getCenterOfInterests()->toArray();
        $profileInterests = $profile->getCenterOfInterests()->toArray();

        // Créer un tableau des IDs des intérêts de l'utilisateur
        $userInterestIds = array_map(function($interest) {
            return $interest->getId();
        }, $userInterests);

        $commonInterestsCount = 0;
        $interestsData = [];

        foreach ($profileInterests as $profileInterest) {
            $isCommon = in_array($profileInterest->getId(), $userInterestIds);
            if ($isCommon) {
                $commonInterestsCount++;
            }

            $interestsData[] = [
                'id' => $profileInterest->getId(),
                'name' => $profileInterest->getName(),
                'isCommon' => $isCommon
            ];
        }

        // Calculer l'âge
        $age = null;
        if ($profile->getBirthDate()) {
            $age = (new \DateTime())->diff($profile->getBirthDate())->y;
        }

        $user = $this->getUser();
        $distance = $userRepository->getDistance($user->getLatitude(), $user->getLongitude(), $profile->getLatitude(), $profile->getLongitude());

        // Construire la réponse
        $data = [
            'id' => $profile->getId(),
            'pseudo' => $profile->getPseudo(),
            'age' => $age,
            'city' => $profile->getCity(),
            'zipCode' => $profile->getZipCode(),
            'presentation' => $profile->getPresentation(),
            'photos' => array_map(function($picture) {
                return [
                    'id' => $picture->getId(),
                    'path' => $picture->getPath(),
                    'isProfilePicture' => $picture->isProfilePicture()
                ];
            }, $pictures),
            'interests' => $interestsData,
            'commonInterestsCount' => $commonInterestsCount,
            'distance' => $distance,
        ];

        return new JsonResponse($data);
    }
}
