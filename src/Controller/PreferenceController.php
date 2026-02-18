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

final class PreferenceController extends AbstractController
{

    #[Route('/preference', name: 'app_preference')]
    public function index(CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();

        return $this->render('preference/index.html.twig', [
            'user' => $user,
        ]);
    }

    #[Route('/preference/update', name: 'app_preference_update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $entityManager, CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();


        $minAge = $request->request->get('_minage');
        $maxAge = $request->request->get('_maxage');
        $genre = $request->request->get('_genre');
        $distance = $request->request->get('_distance');

        $mailNotification = $request->request->get('_mail_notification') === 'on';



        // Gérer les préférences
        $preference = $user->getPreference();

        if ($preference) {
            // Convertir en int ou null
            $minAge = $minAge !== '' ? (int)$minAge : null;
            $maxAge = $maxAge !== '' ? (int)$maxAge : null;

            $preference->setAgeMin($minAge);

            $preference->setAgeMax($maxAge);

            if ($genre !== '') {
                $preference->setGenderType(Gender::from($genre));
            } else {
                $preference->setGenderType(null);
            }

            $preference->setDistanceMax((int)$distance);

            $preference->setMailNotification($mailNotification);

        }

        // Sauvegarder en base de données
        $entityManager->flush();

        $this->addFlash('success', 'Vos préférences ont été mis à jour avec succès !');

        return $this->redirectToRoute('app_preference');
    }
}
