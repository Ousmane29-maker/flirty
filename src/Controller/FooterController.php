<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FooterController extends AbstractController
{
    #[Route('/fonctionnalites', name: 'app_functionality')]
    public function functionality(): Response
    {
        return $this->render('footer/functionality.html.twig');
    }

    #[Route('/about', name: 'app_about')]
    public function about(): Response
    {
        return $this->render('footer/about.html.twig');
    }

    #[Route('/contact', name: 'app_contact')]
    public function contact(): Response
    {
        return $this->render('footer/contact.html.twig');
    }

    #[Route('/confidentialite', name: 'app_privacy')]
    public function privacy(): Response
    {
        return $this->render('footer/privacy.html.twig');
    }

    #[Route('/cgu', name: 'app_terms')]
    public function terms(): Response
    {
        return $this->render('footer/terms.html.twig');
    }

}
