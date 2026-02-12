<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LikesController extends AbstractController
{
    #[Route('/likes', name: 'app_likes')]
    public function index(): Response
    {
        return $this->render('likes/index.html.twig', [
            'user' => $this->getUser(),
            'controller_name' => 'LikesController',
        ]);
    }
}
