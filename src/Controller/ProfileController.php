<?php

namespace App\Controller;

use App\Repository\CenterOfInterestRepository;
use App\Entity\RegisteredUser;
use App\Entity\Preference;
use App\Enum\Gender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{

    #[Route('/profile', name: 'app_profile')]
    public function index(CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();


        // Récupérer tous les centres d'intérêt disponibles
        $allCentersOfInterest = $centerOfInterestRepository->findAll();

        // Récupérer les centres d'intérêt de l'utilisateur
        $userCenterOfInterests = $user->getCenterOfInterests();
        $userCenterOfInterestIds = [];
        foreach ($userCenterOfInterests as $interest) {
            $userCenterOfInterestIds[] = $interest->getId();
        }

        // Trier les centres d'intérêt : ceux de l'utilisateur en premier
        $sortedInterests = [];
        $remainingInterests = [];

        foreach ($allCentersOfInterest as $interest) {
            if (in_array($interest->getId(), $userCenterOfInterestIds)) {
                $sortedInterests[] = $interest;
            } else {
                $remainingInterests[] = $interest;
            }
        }

        // Fusionner les tableaux : préférences de l'utilisateur d'abord
        $sortedInterests = array_merge($sortedInterests, $remainingInterests);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'centers_of_interest' => $sortedInterests,
            'user_interest_ids' => $userCenterOfInterestIds,
        ]);
    }

    #[Route('/profile/update', name: 'app_profile_update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $entityManager, CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();


        // Récupérer les données du formulaire
        $birthdate = $request->request->get('_birthdate');
        $genre = $request->request->get('_genre');
        $city = $request->request->get('_city');
        $neighborhood = $request->request->get('_neighborhood');
        $bio = $request->request->get('_bio');


        $publicProfile = $request->request->get('_public_profile') === 'on';

        $selectedInterests = $request->request->all('interests') ?? [];

        // Mettre à jour les informations personnelles

        if ($birthdate) {
            try {
                $birthDate = new \DateTime($birthdate);
                $today = new \DateTime();

                $age = $today->diff($birthDate)->y;

                if ($age < 18) {
                    $this->addFlash('danger', 'Date de naissance invalide : age < 18 ans.');
                    return $this->redirectToRoute('app_profile');
                } else {
                    $user->setBirthDate($birthDate);
                }

            } catch (\Exception $e) {
                $this->addFlash('error', 'Date de naissance invalide.');
                return $this->redirectToRoute('app_profile');
            }
        }

        if ($genre) {
            $user->setGender(Gender::from($genre));
        }

        if ($city) {
            $user->setCity($city);
        }

        if ($neighborhood) {
            $user->setNeighborhood($neighborhood);
        }

        if ($bio) {
            $user->setPresentation($bio);
        }

        $user->setVisible($publicProfile);

        // Mettre à jour les centres d'intérêt
        // Supprimer tous les centres d'intérêt actuels
        foreach ($user->getCenterOfInterests() as $interest) {
            $user->removeCenterOfInterest($interest);
        }

        // Ajouter les nouveaux centres d'intérêt sélectionnés
        foreach ($selectedInterests as $interestId) {
            $interest = $centerOfInterestRepository->find($interestId);
            if ($interest) {
                $user->addCenterOfInterest($interest);
            }
        }


        // Sauvegarder en base de données
        $entityManager->flush();

        $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');

        return $this->redirectToRoute('app_profile');
    }
}
