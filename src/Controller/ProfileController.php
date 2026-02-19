<?php

namespace App\Controller;

use App\Repository\CenterOfInterestRepository;
use App\Entity\RegisteredUser;
use App\Entity\Preference;
use App\Entity\Picture;
use App\Enum\Gender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Psr\Log\LoggerInterface;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ProfileController extends AbstractController
{

    #[Route('/profile', name: 'app_profile')]
    public function index(CenterOfInterestRepository $centerOfInterestRepository): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();


        // Récupérer tous les centres d'intérêt disponibles
        $allCentersOfInterest = $centerOfInterestRepository->findAll();

        // Récupérer les centres d'intérêt de l'utilisateur
        $userCenterOfInterests = $user->getCenterOfInterests();
        $userCenterOfInterestIds = [];
        foreach ($userCenterOfInterests as $interest) {
            $userCenterOfInterestIds[] = $interest->getId();
        }

        // Trier les centres d'intérêt : ceux de l'utilisateur en premier
        $sortedInterests = [];
        $remainingInterests = [];

        foreach ($allCentersOfInterest as $interest) {
            if (in_array($interest->getId(), $userCenterOfInterestIds)) {
                $sortedInterests[] = $interest;
            } else {
                $remainingInterests[] = $interest;
            }
        }

        // Fusionner les tableaux : préférences de l'utilisateur d'abord
        $sortedInterests = array_merge($sortedInterests, $remainingInterests);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'centers_of_interest' => $sortedInterests,
            'user_interest_ids' => $userCenterOfInterestIds,
        ]);
    }

    #[Route('/profile/update', name: 'app_profile_update', methods: ['POST'])]
    public function update(Request $request, EntityManagerInterface $entityManager, CenterOfInterestRepository $centerOfInterestRepository, LoggerInterface $logger, SluggerInterface $slugger): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();


        // Récupérer les données du formulaire
        $birthdate = $request->request->get('_birthdate');
        $genre = $request->request->get('_genre');
        $city = $request->request->get('_city');
        $neighborhood = $request->request->get('_neighborhood');
        $bio = $request->request->get('_bio');


        $publicProfile = $request->request->get('_public_profile') === 'on';

        $selectedInterests = $request->request->all('interests') ?? [];

        // Mettre à jour les informations personnelles

        if ($birthdate) {
            try {
                $birthDate = new \DateTime($birthdate);
                $today = new \DateTime();

                $age = $today->diff($birthDate)->y;

                if ($age < 18) {
                    $this->addFlash('danger', 'Date de naissance invalide : age < 18 ans.');
                    return $this->redirectToRoute('app_profile');
                } else {
                    $user->setBirthDate($birthDate);
                }

            } catch (\Exception $e) {
                $this->addFlash('error', 'Date de naissance invalide.');
                return $this->redirectToRoute('app_profile');
            }
        }

        if ($genre) {
            $user->setGender(Gender::from($genre));
        }

        if ($city) {
            $user->setCity($city);
        }

        if ($neighborhood) {
            $user->setNeighborhood($neighborhood);
        }

        if ($bio) {
            $user->setPresentation($bio);
        }

        $user->setVisible($publicProfile);

        // Mettre à jour les centres d'intérêt
        // Supprimer tous les centres d'intérêt actuels
        foreach ($user->getCenterOfInterests() as $interest) {
            $user->removeCenterOfInterest($interest);
        }

        // Ajouter les nouveaux centres d'intérêt sélectionnés
        foreach ($selectedInterests as $interestId) {
            $interest = $centerOfInterestRepository->find($interestId);
            if ($interest) {
                $user->addCenterOfInterest($interest);
            }
        }


        $logger->info("here1");
        // Gestion des images
        $pictureFiles = $request->files->get('new_photos');
        $logger->info("here2");
        if ($pictureFiles) {
            $logger->info("here3");
            foreach ($pictureFiles as $pictureFile) {
                $logger->info("here4");
                if ($pictureFile) {
                    $logger->info("here5");
                    $originalFilename = pathinfo($pictureFile->getClientOriginalName(), PATHINFO_FILENAME);
                    $safeFilename = $slugger->slug($originalFilename);
                    $newFilename = $safeFilename . '-' . uniqid() . '.' . $pictureFile->guessExtension();

                    $logger->info("here6");
                    try {
                        $pictureFile->move(
                            $this->getParameter('uploads_images_dir'),
                            $newFilename
                        );


                        $picture = new Picture();
                        $picture->setPath($newFilename);
                        $user->addPicture($picture);

                        $entityManager->persist($picture);
                    } catch (FileException $e) {
                        $this->addFlash('error', 'Erreur lors de l\'upload d\'une image.');
                    }
                }
            }
        }

        $photosToDelete = $request->request->all('delete_photos') ?? [];
        foreach ($photosToDelete as $photoId) {
            $picture = $entityManager->getRepository(Picture::class)->find($photoId);
            // On supprime le fichier sur le disque
            $filePath = $this->getParameter('uploads_images_dir') . '/' . $picture->getPath();
            if (file_exists($filePath)) {
                unlink($filePath);
            }
            // On supprime l'entité
            $entityManager->remove($picture);

        }

        // Sauvegarder en base de données
        $entityManager->flush();

        $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');

        return $this->redirectToRoute('app_profile');
    }

    #[Route('/profile/photo/{filename}', name: 'view_profile_photo')]
    public function viewPhoto(string $filename): BinaryFileResponse
    {
        $filename = basename($filename);

        $filePath = $this->getParameter('uploads_images_dir') . '/' . $filename;

        if (!file_exists($filePath)) {
            throw $this->createNotFoundException('Cette photo n\'existe pas.');
        }
        return new BinaryFileResponse($filePath);
    }

}
