<?php
namespace App\Controller;

use App\Entity\Interaction;
use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use App\Enum\InteractionType;
use App\Repository\InteractionRepository;
use App\Repository\RegisteredUserRepository;
use App\Repository\MutualLikeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;

final class InteractionController extends AbstractController {
    #[Route('/interaction/{id}/{type}', name: 'app_interaction', methods: ['POST'])]
    public function handleInteraction(int $id, string $type, RegisteredUserRepository $userRepository, EntityManagerInterface $entityManager,
                                      MailerInterface $mailer, InteractionRepository $interactionRepository, MutualLikeRepository $mutualLikeRepository): JsonResponse {
        /** @var RegisteredUser $fromUser */
        $fromUser = $this->getUser();

        if (!$fromUser) {
            return new JsonResponse(['error' => 'Non authentifié'], 401);
        }

        /** @var RegisteredUser|null $toUser */
        $toUser = $userRepository->find($id);

        // Utilisateur cible introuvable
        if (!$toUser) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé'], 404);
        }

        // interdire self-like
        if ($fromUser->getId() === $toUser->getId()) {
            return new JsonResponse(['error' => 'Action interdite'], 400);
        }

        if (!in_array($type, ['like', 'pass', 'unlike'], true)) {
            return new JsonResponse(['error' => 'Type invalide'], 400);
        }

        if ($type === 'unlike') {
            $like = $interactionRepository->findExisting($fromUser, $toUser, InteractionType::LIKE);
            if ($like) {
                $entityManager->remove($like);
            }

            $match = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);
            if ($match) {
                $entityManager->remove($match);
            }

            $entityManager->flush();

            return new JsonResponse([
                'status' => 'success',
                'message' => 'Like retiré',
                'type' => 'unlike',
                'matched' => false,
            ]);
        }

        $interactionType = ($type === 'like') ? InteractionType::LIKE : InteractionType::PASS;

        // si un match existe déjà, on le renvoye dans la réponse
        $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

        // éviter doublons
        $already = $interactionRepository->findExisting($fromUser, $toUser, $interactionType);
        if ($already) {
            return new JsonResponse([
                'status' => 'success',
                'message' => 'Interaction déjà enregistrée',
                'type' => $type,
                'matched' => $existingMatch !== null,
            ]);
        }


        if ($interactionType === InteractionType::LIKE) {
            $oldPass = $interactionRepository->findExisting($fromUser, $toUser, InteractionType::PASS);
            if ($oldPass) {
                $entityManager->remove($oldPass);
            }
        }

        // creation interaction
        $interaction = new Interaction();
        $interaction->setFromUser($fromUser);
        $interaction->setToUser($toUser);
        $interaction->setType($interactionType);
        $entityManager->persist($interaction);

        $matched = false;

        // Like en retour, créer MutualLike
        if ($interactionType === InteractionType::LIKE) {
            $reverseLike = $interactionRepository->findReverseLike($toUser, $fromUser);

            if ($reverseLike) {
                // match déjà existant
                $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

                if (!$existingMatch) {
                    $match = new MutualLike();
                    $match->setUser1($fromUser);
                    $match->setUser2($toUser);
                    $match->setDate(new \DateTime());

                    $entityManager->persist($match);
                }
            }

            $preference = $toUser->getPreference();
            if ($preference !== null && $preference->isMailNotification()) {
                $email = (new TemplatedEmail())
                    ->from(new Address('no-reply@appdating.com', 'AppDating'))
                    ->to($toUser->getEmail())
                    ->subject('Nouveau like reçu')
                    ->htmlTemplate('mail/new_like.html.twig')
                    ->context([
                        'sender' => $fromUser,
                        'recipient' => $toUser,
                    ]);

                $mailer->send($email);
            }
        }

        $entityManager->flush();

        $matchNow = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

        return new JsonResponse([
            'status' => 'success',
            'message' => 'Interaction enregistrée',
            'type' => $type,
            'matched' => $matchNow !== null,
        ]);
    }
}
