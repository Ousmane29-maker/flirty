<?php

namespace App\Controller;

use App\Form\ProfileFormType;
use App\Repository\CenterOfInterestRepository;
use App\Entity\RegisteredUser;
use App\Entity\Picture;
use App\Enum\Gender;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

final class ProfileController extends AbstractController
{

    #[Route('/profile', name: 'app_profile')]
    public function index(Request $request, CenterOfInterestRepository $centerOfInterestRepository, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_login');
        }

        /** @var RegisteredUser $user */
        $user = $this->getUser();
        $form = $this->createForm(ProfileFormType::class, $user);
        $form->handleRequest($request);


        if($form->isSubmitted() && $form->isValid()){

            /** Centres d'intérêt */
            foreach ($user->getCenterOfInterests() as $interest) {
                $user->removeCenterOfInterest($interest);
            }

            $selectedInterests = $request->request->all('interests') ?? [];

            foreach ($selectedInterests as $interestId) {
                $interest = $centerOfInterestRepository->find($interestId);
                if ($interest) {
                    $user->addCenterOfInterest($interest);
                }
            }
            /* Localisation */
            $lat = $request->request->get('lat');
            $lon = $request->request->get('lon');
            if ($lat && $lon) {
                $user->setLatitude((float)$lat);
                $user->setLongitude((float)$lon);
            }

            /** Upload photos */
            $pictureFiles = $form->get('new_photos')->getData();

            if ($pictureFiles) {
                foreach ($pictureFiles as $pictureFile) {
                    if ($pictureFile) {
                        $originalFilename = pathinfo($pictureFile->getClientOriginalName(), PATHINFO_FILENAME);
                        $safeFilename = $slugger->slug($originalFilename);
                        $newFilename = $safeFilename.'-'.uniqid().'.'.$pictureFile->guessExtension();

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

            /** Suppression photos */
            $photosToDelete = $request->request->all('delete_photos') ?? [];
            foreach ($photosToDelete as $photoId) {
                $picture = $entityManager->getRepository(Picture::class)->find($photoId);

                if ($picture) {
                    $filePath = $this->getParameter('uploads_images_dir').'/'.$picture->getPath();

                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }

                    $entityManager->remove($picture);
                }
            }

            /** Gestion photo principale */
            $profilePictureId = $request->request->get('profile_picture_id');

            foreach ($user->getPictures() as $picture) {
                $picture->setIsProfilePicture(false);
            }

            if ($profilePictureId) {
                $picture = $entityManager->getRepository(Picture::class)->find($profilePictureId);
                if ($picture && $picture->getUser() === $user) {
                    $picture->setIsProfilePicture(true);
                }
            }


            $entityManager->flush();

            $this->addFlash('success', 'Votre profil a été mis à jour avec succès !');

            return $this->redirectToRoute('app_profile');

        }
        if ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash('danger', 'Vérifiez et corrigez les informations saisies.');
        }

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


        $pictures = $user->getPictures()->toArray();
        usort($pictures, function ($a, $b) {
            return $b->isProfilePicture() <=> $a->isProfilePicture();
        });

        return $this->render('profile/index.html.twig', [
            'profileForm' => $form,
            'user' => $user,
            'centers_of_interest' => $sortedInterests,
            'user_interest_ids' => $userCenterOfInterestIds,
            'pictures' => $pictures,
        ]);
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
