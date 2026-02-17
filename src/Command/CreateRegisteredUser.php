<?php

namespace App\Command;

use App\Entity\CenterOfInterest;
use App\Entity\Preference;
use App\Entity\RegisteredUser;
use App\Enum\Gender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-registered-user')]
class CreateRegisteredUser extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('count', InputArgument::OPTIONAL, 'Nombre d\'utilisateurs à créer', 10);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = (int) $input->getArgument('count');

        // Récupérer tous les centres d'intérêt disponibles
        $allCentersOfInterest = $this->entityManager
            ->getRepository(CenterOfInterest::class)
            ->findAll();

        if (count($allCentersOfInterest) < 3) {
            $output->writeln('<error>Il faut au moins 3 centres d\'intérêt dans la base de données.</error>');
            $output->writeln('Exécutez d\'abord: php bin/console app:create-center-of-interest');
            return Command::FAILURE;
        }

        $cities = ['Nancy', 'Metz', 'Paris', 'Lyon', 'Marseille', 'Toulouse', 'Nice', 'Nantes', 'Bordeaux', 'Lille', 'Strasbourg', 'Montpellier'];
        $presentation = [
            'Célibataire et prêt(e) à rencontrer',
            'Ici pour faire des rencontres',
            'Envie de nouvelles aventures',
            'À la recherche de l\'amour',
            'Ouvert(e) aux belles rencontres'
        ];

        for ($i = 1; $i <= $count; $i++) {
            $userId = 'user' . $i;

            $user = new RegisteredUser();
            $user->setEmail($userId . '@gmail.com');
            $user->setPseudo($userId);
            $user->setRoles(['ROLE_USER']);
            $user->setIsVerified(true);
            $user->setStatus('active');
            $user->setPresentation($presentation[array_rand($presentation)]);

            // Alterner entre les genres
            $gender = $i % 2 === 0 ? Gender::MALE : Gender::FEMALE;
            $user->setGender($gender);

            // Date de naissance aléatoire (entre 18 et 50 ans)
            $age = rand(18, 50);
            $birthDate = new \DateTime();
            $birthDate->modify("-$age years");
            $user->setBirthDate($birthDate);

            // Ville aléatoire
            $user->setCity($cities[array_rand($cities)]);

            // Hacher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($user, $userId);
            $user->setPassword($hashedPassword);



            // Créer les préférences
            $preference = new Preference();

            // Si l'utilisateur est un homme, il cherche des femmes et vice versa
            $gender = $gender === Gender::MALE ? Gender::FEMALE : Gender::MALE;
            $preference->setGenderType($gender);

            // Âge min/max basé sur l'âge de l'utilisateur (+/- 10 ans)
            $preference->setAgeMin(max(18, $age - 10));
            $preference->setAgeMax(min(70, $age + 10));

            // Distance max aléatoire entre 10 et 100 km
            $preference->setDistanceMax(rand(2, 20) * 5); // Multiple de 5

            // Associer la préférence à l'utilisateur
            $user->setPreference($preference);


            // Ajouter 3 centres d'intérêt aléatoires
            $shuffledInterests = $allCentersOfInterest;
            shuffle($shuffledInterests);
            $selectedInterests = array_slice($shuffledInterests, 0, 3);

            foreach ($selectedInterests as $interest) {
                $user->addCenterOfInterest($interest);
            }

            $this->entityManager->persist($user);
        }

        $this->entityManager->flush();

        $output->writeln(sprintf('%d utilisateurs créés avec succès !', $count));
        $output->writeln('Format: userID@gmail.com / userID');
        $output->writeln('Chaque utilisateur a des préférences et 3 centres d\'intérêt configurés.');

        return Command::SUCCESS;
    }
}
