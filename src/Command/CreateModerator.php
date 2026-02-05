<?php

namespace App\Command;

use App\Entity\Moderator;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-moderator')]
class CreateModerator extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $moderator = new Moderator();
        $moderator->setEmail('moderator@flirty.fr');
        $moderator->setPseudo('Moderator');
        $moderator->setRoles(['ROLE_MODERATOR', 'ROLE_USER']);
        $moderator->setIsVerified(true);

        $hashedPassword = $this->passwordHasher->hashPassword($moderator,'adminFlirty');
        $moderator->setPassword($hashedPassword);

        $this->entityManager->persist($moderator);
        $this->entityManager->flush();

        $output->writeln('Modérateur créé avec succès !');
        $output->writeln('Email: moderator@flirty.fr');
        $output->writeln('Mot de passe: adminFlirty');

        return Command::SUCCESS;
    }
}
