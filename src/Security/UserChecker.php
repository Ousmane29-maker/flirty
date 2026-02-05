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
    }

    public function checkPostAuth(UserInterface $user): void
    {
        // TODO: Implement checkPostAuth() method.
    }
}
