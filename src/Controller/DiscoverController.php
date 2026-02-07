<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\RegisteredUser ;
use App\Enum\Gender ;


final class DiscoverController extends AbstractController
{
    #[Route('/discover', name: 'app_discover')]
    public function index(): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        $profiles = [];
        //faux profil
        $ouz = new RegisteredUser();
        $ouz->setPseudo('Ousmane');
        $ouz->setGender(Gender::MALE);
        $ouz->setBirthDate(new \DateTime('1996-05-15'));
        $ouz->setCity('Nancy');
        $ouz->setNeighborhood('Villier-Lés-Nancy');
        $ouz->setPresentation("Architecte d'intérieur passionné par le design et la randonnée. Je cherche quelqu'un pour partager des moments simples.");

        $profiles[] = $ouz;

        return $this->render('discover/index.html.twig', [
            'user' => $this->getUser(),
            'controller_name' => 'DiscoverController',
            'profiles' => $profiles,
        ]);
    }
}
