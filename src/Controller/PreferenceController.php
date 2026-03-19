<?php

namespace App\Controller;

use App\Repository\CenterOfInterestRepository;
use App\Entity\RegisteredUser;
use App\Entity\Preference;
use App\Enum\Gender;
use App\Repository\InteractionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use App\Form\PreferenceFormType;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PreferenceController extends AbstractController
{

    #[Route('/preference', name: 'app_preference')]
    public function index(Request $request, EntityManagerInterface $entityManager, InteractionRepository $interactionRepository, CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();
        $preference = $user->getPreference();

        $form = $this->createForm(PreferenceFormType::class, $preference);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $interactionRepository->resetPassedByUser($user); // clean the profile that I already passed
            $entityManager->flush();

            $this->addFlash('success', 'Vos préférences ont été mises à jour avec succès !');

            return $this->redirectToRoute('app_preference');
        }
        if ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('danger', 'Vérifiez et corrigez les informations saisies.');
        }

        return $this->render('preference/index.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }


}
