<?php

namespace App\Command;

use App\Entity\CenterOfInterest;
use App\Entity\Preference;
use App\Entity\Picture;
use App\Entity\RegisteredUser;
use App\Enum\Gender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

#[AsCommand(name: 'app:create-user')]
class CreateRegisteredUser extends Command
{
    private string $uploadsImagesDir;

    public function __construct(
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher,
        ParameterBagInterface $params
    ) {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;
        $this->uploadsImagesDir = $params->get('uploads_images_dir');
    }

    protected function configure(): void
    {
        $this->addArgument('count', InputArgument::OPTIONAL, 'Nombre d\'utilisateurs à créer', 20);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $existingCount = (int) $this->entityManager
            ->getRepository(RegisteredUser::class)
            ->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.email LIKE :pattern')
            ->setParameter('pattern', 'user%@gmail.com')
            ->getQuery()
            ->getSingleScalarResult();

        $startIndex = $existingCount + 1;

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

        $cityData = [
            'Vandœuvre-lès-Nancy' => ['zip' => '54500', 'lat' => 48.6596, 'lon' => 6.1732],
            'Villers-lès-Nancy'   => ['zip' => '54600', 'lat' => 48.6698, 'lon' => 6.1472],
            'Laxou'               => ['zip' => '54520', 'lat' => 48.6854, 'lon' => 6.1444],
            'Nancy'               => ['zip' => '54000', 'lat' => 48.6937, 'lon' => 6.1833],
            'Maxéville'           => ['zip' => '54320', 'lat' => 48.7111, 'lon' => 6.1601],
            'Saint-Max'           => ['zip' => '54130', 'lat' => 48.7005, 'lon' => 6.2062],
            'Malzéville'          => ['zip' => '54220', 'lat' => 48.7093, 'lon' => 6.1856],
            'Jarville-la-Malgrange'=> ['zip' => '54140', 'lat' => 48.6690, 'lon' => 6.2045],
            'Tomblaine'           => ['zip' => '54510', 'lat' => 48.6865, 'lon' => 6.2114],
            'Heillecourt'         => ['zip' => '54180', 'lat' => 48.6534, 'lon' => 6.1925],
            'Metz' => ['zip' => '57000', 'lat' => 49.1193, 'lon' => 6.1757],
            'Paris' => ['zip' => '75000', 'lat' => 48.8566, 'lon' => 2.3522],
            'Lyon' => ['zip' => '69000', 'lat' => 45.7640, 'lon' => 4.8357],
            'Marseille' => ['zip' => '13000', 'lat' => 43.2965, 'lon' => 5.3698],
            'Toulouse' => ['zip' => '31000', 'lat' => 43.6047, 'lon' => 1.4442],
            'Nice' => ['zip' => '06000', 'lat' => 43.7102, 'lon' => 7.2620],
            'Nantes' => ['zip' => '44000', 'lat' => 47.2184, 'lon' => -1.5536],
            'Bordeaux' => ['zip' => '33000', 'lat' => 44.8378, 'lon' => -0.5792],
            'Lille' => ['zip' => '59000', 'lat' => 50.6292, 'lon' => 3.0573],
            'Strasbourg' => ['zip' => '67000', 'lat' => 48.5734, 'lon' => 7.7521],
            'Montpellier' => ['zip' => '34000', 'lat' => 43.6108, 'lon' => 3.8767],
        ];
        $presentation = [
            'Célibataire et prêt(e) à rencontrer',
            'Ici pour faire des rencontres',
            'Envie de nouvelles aventures',
            'À la recherche de l\'amour',
            'Ouvert(e) aux belles rencontres'
        ];

        for ($i = 1; $i <= $count; $i++) {
            $num = $startIndex + $i;
            $userId = 'user' . $num;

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
            $cityName = array_rand($cityData);
            $data = $cityData[$cityName];

            $user->setCity($cityName);
            $user->setZipCode($data['zip']);
            $user->setLatitude($data['lat']);
            $user->setLongitude($data['lon']);

            // Hacher le mot de passe
            $hashedPassword = $this->passwordHasher->hashPassword($user, $userId);
            $user->setPassword($hashedPassword);



            // Créer les préférences
            $preference = new Preference();

            // Si l'utilisateur est un homme, il cherche des femmes et vice versa
            $preferenceGender = $gender === Gender::MALE ? Gender::FEMALE : Gender::MALE;
            $preference->setGenderType($preferenceGender);

            // Âge min/max basé sur l'âge de l'utilisateur (+/- 10 ans)
            $preference->setAgeMin(max(18, $age - 10));
            $preference->setAgeMax(min(70, $age + 10));

            // Distance max aléatoire entre 10 et 100 km
            $preference->setDistanceMax(rand(2, 20) * 5); // Multiple de 5

            //pour tester envoyer le email
            $preference->setMailNotification((bool) random_int(0, 1));

            // Associer la préférence à l'utilisateur
            $user->setPreference($preference);

            $preference->setUser($user);                 // Preference a setUser）
            $this->entityManager->persist($preference);  //  sauvegarder Preference


            // Ajouter 3 centres d'intérêt aléatoires
            $shuffledInterests = $allCentersOfInterest;
            shuffle($shuffledInterests);
            $selectedInterests = array_slice($shuffledInterests, 0, 3);

            foreach ($selectedInterests as $interest) {
                $user->addCenterOfInterest($interest);
            }

            $this->entityManager->persist($user);


                $imageIndex = $i % 5;

                // Images disponibles pour chaque genre
                $maleImages = ['h1.jpg', 'h2.jpg', 'h3.jpg', 'h4.jpg', 'h5.jpg'];
                $femaleImages = ['f1.jpg', 'f2.jpg', 'f3.jpg', 'f4.jpg', 'f5.jpg'];

                $avatarsDir = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'avatar';
                $uploadDir = $this->uploadsImagesDir;

                // Attribution de l'image
                $avatarFile = $gender === Gender::MALE ? $maleImages[$imageIndex] : $femaleImages[$imageIndex];
                $sourcePath = $avatarsDir . DIRECTORY_SEPARATOR . $avatarFile;
                $newFilename = pathinfo($avatarFile, PATHINFO_FILENAME) . '-' . uniqid() . '.jpg';
                $destPath = $uploadDir . DIRECTORY_SEPARATOR . $newFilename;

                // Vérifier que la source existe avant de copier
                if (!file_exists($sourcePath)) {
                    $output->writeln('<error>Image source introuvable : ' . $sourcePath . '</error>');
                    return Command::FAILURE;
                }

                // Créer le dossier de destination s'il n'existe pas
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                copy($sourcePath, $destPath);

                // Créer l'entité Picture et associer à l'utilisateur
                $picture = new Picture();
                $picture->setPath($newFilename);
                $picture->setIsProfilePicture(true); // met la photo comme principale
                $user->addPicture($picture);

                $this->entityManager->persist($picture);



        }

        $this->entityManager->flush();

        $output->writeln(sprintf('%d utilisateurs créés avec succès !', $count));
        $output->writeln('Format: userID@gmail.com / userID');
        $output->writeln('Chaque utilisateur a des préférences et 3 centres d\'intérêt configurés.');

        return Command::SUCCESS;
    }
}
