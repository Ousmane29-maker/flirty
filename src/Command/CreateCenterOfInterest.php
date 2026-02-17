<?php

namespace App\Command;

use App\Entity\CenterOfInterest;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:create-center-of-interest')]
class CreateCenterOfInterest extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $centersOfInterest = [
            'Voyage',
            'Cuisine',
            'Sport',
            'Musique',
            'Cinéma',
            'Lecture',
            'Photographie',
            'Danse',
            'Gaming',
            'Art',
            'Mode',
            'Fitness',
            'Yoga',
            'Randonnée',
            'Plage',
            'Animaux',
            'Nature',
            'Technologie',
            'Gastronomie',
            'Concerts',
            'Festivals',
            'Séries TV',
            'Théâtre',
            'Méditation',
            'Bénévolat',
            'Café',
            'Astronomie',
            'Écologie',
            'DIY & Bricolage'
        ];

        $count = 0;
        foreach ($centersOfInterest as $interest) {
            // Vérifier si le centre d'intérêt existe déjà
            $existing = $this->entityManager
                ->getRepository(CenterOfInterest::class)
                ->findOneBy(['name' => $interest]);

            if (!$existing) {
                $centerOfInterest = new CenterOfInterest();
                $centerOfInterest->setName($interest);
                $this->entityManager->persist($centerOfInterest);
                $count++;
            }
        }

        $this->entityManager->flush();

        $output->writeln(sprintf('%d centres d\'intérêt créés avec succès !', $count));

        return Command::SUCCESS;
    }
}
