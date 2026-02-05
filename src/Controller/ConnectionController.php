<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class ConnectionController extends AbstractController
{
    #[Route('/login', name: 'app_login')]
    public function login(AuthenticationUtils $authenticationUtils): Response
    {
        //if user has already logged in
        if ($this->getUser()) {
            $user = $this->getUser();

            // check if RegisteredUser verified log in
            if ($user instanceof RegisteredUser) {
                // if not verify, refuse to login
                if ($user->getStatus() !== 'validé') {

                    $this->addFlash('warning', 'Votre compte est en attente de validation. Vous recevrez un email dès que votre compte sera validé.');

                    // log out
                    return $this->redirectToRoute('app_logout');
                }
            }

            // if validate, go back to homepage
            return $this->redirectToRoute('app_home_page');
        }

        $error = $authenticationUtils->getLastAuthenticationError();

        // get user's email from last time
        $lastUsername = $authenticationUtils->getLastUsername();

        return $this->render('connection/login.html.twig', [
            'last_username' => $lastUsername,
            'error' => $error,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(): void
    {

        throw new \LogicException('This method can be blank - it will be intercepted by the logout key on your firewall.');
    }
}
