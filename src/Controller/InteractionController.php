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

    // Méthode privée extraite (v2) avec try/catch pour éviter les erreurs silencieuses
    private function sendLikeEmail(RegisteredUser $fromUser, RegisteredUser $toUser, MailerInterface $mailer): void
    {
        $preference = $toUser->getPreference();

        if ($preference !== null && $preference->isMailNotification()) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address('no-reply@appdating.com', 'Flirty'))
                    ->to($toUser->getEmail())
                    ->subject('Nouveau like reçu')
                    ->htmlTemplate('mail/new_like.html.twig')
                    ->context([
                        'sender' => $fromUser,
                        'recipient' => $toUser,
                    ]);

                $mailer->send($email);
            } catch (\Exception $e) {
                // Erreur d'envoi mail non bloquante
            }
        }
    }

    #[Route('/interaction/{id}/{type}', name: 'app_interaction', methods: ['POST'])]
    public function handleInteraction(
        int $id,
        string $type,
        RegisteredUserRepository $userRepository,
        EntityManagerInterface $entityManager,
        MailerInterface $mailer,
        InteractionRepository $interactionRepository,
        MutualLikeRepository $mutualLikeRepository
    ): JsonResponse {
        /** @var RegisteredUser $fromUser */
        $fromUser = $this->getUser();

        if (!$fromUser) {
            return new JsonResponse(['error' => 'Non authentifié'], 401);
        }

        /** @var RegisteredUser|null $toUser */
        $toUser = $userRepository->find($id);

        if (!$toUser) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé'], 404);
        }

        // Interdire self-like (v1)
        if ($fromUser->getId() === $toUser->getId()) {
            return new JsonResponse(['error' => 'Action interdite'], 400);
        }

        if (!in_array($type, ['like', 'pass', 'unlike'], true)) {
            return new JsonResponse(['error' => 'Type invalide'], 400);
        }

        // Gestion unlike (v1)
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

        // Si un match existe déjà, on le renvoie dans la réponse
        $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

        // Éviter les doublons
        $already = $interactionRepository->findExisting($fromUser, $toUser, $interactionType);
        if ($already) {
            return new JsonResponse([
                'status' => 'success',
                'message' => 'Interaction déjà enregistrée',
                'type' => $type,
                'matched' => $existingMatch !== null,
            ]);
        }

        // Si on like, supprimer un éventuel pass existant
        if ($interactionType === InteractionType::LIKE) {
            $oldPass = $interactionRepository->findExisting($fromUser, $toUser, InteractionType::PASS);
            if ($oldPass) {
                $entityManager->remove($oldPass);
            }
        }

        // Création de l'interaction
        $interaction = new Interaction();
        $interaction->setFromUser($fromUser);
        $interaction->setToUser($toUser);
        $interaction->setType($interactionType);
        $entityManager->persist($interaction);

        // Gestion MutualLike en cas de like réciproque
        if ($interactionType === InteractionType::LIKE) {
            $reverseLike = $interactionRepository->findReverseLike($toUser, $fromUser);

            if ($reverseLike) {
                $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

                if (!$existingMatch) {
                    $match = new MutualLike();
                    $match->setUser1($fromUser);
                    $match->setUser2($toUser);
                    $match->setDate(new \DateTime());

                    $entityManager->persist($match);
                }
            }

            // Envoi de l'email
            $this->sendLikeEmail($fromUser, $toUser, $mailer);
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
