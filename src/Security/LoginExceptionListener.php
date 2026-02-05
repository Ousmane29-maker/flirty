<?php


namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\RouterInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;

#[AsEventListener(event: LoginFailureEvent::class)]
class LoginExceptionListener
{
    public function __construct(
        private RequestStack    $requestStack,
        private RouterInterface $router
    )
    {
    }

    public function __invoke(LoginFailureEvent $event): void
    {
        $exception = $event->getException();

        if ($exception instanceof CustomUserMessageAccountStatusException) {
            $session = $this->requestStack->getSession();
            // Ajouter le message en tant que flash warning
            $session->getFlashBag()->add('warning', $exception->getMessage());

            // Supprimer l'erreur de la session pour éviter le double affichage
            $session->remove('_security.last_error');

            // Rediriger vers la page de login
            $response = new RedirectResponse($this->router->generate('app_login'));
            $event->setResponse($response);
        }
    }
}
