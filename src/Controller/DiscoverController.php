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

        return $this->render('discover/index.html.twig', [
            'user' => $this->getUser(),
            'controller_name' => 'DiscoverController',
        ]);
    }
}
