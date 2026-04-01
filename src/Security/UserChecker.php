<?php

namespace App\Security;

use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class UserChecker implements UserCheckerInterface
{

    public function checkPreAuth(UserInterface $user): void
    {
        // TODO: Implement checkPreAuth() method.
        if (!$user->isVerified()) {
            throw new CustomUserMessageAccountStatusException(
                'Votre compte est en attente de validation. Vous recevrez un email dès qu’il sera validé.'
            );
        }

        if (!$user instanceof RegisteredUser) return;

        if ( $user->getStatus() === 'blocked') {
            throw new CustomUserMessageAccountStatusException(
                'Votre compte a été suspendu suite à un signalement. Contactez le support si vous pensez que c\'est une erreur.'
            );
        }
    }

    public function checkPostAuth(UserInterface $user): void
    {
        // TODO: Implement checkPostAuth() method.
    }
}
