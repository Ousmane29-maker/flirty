<?php
namespace App\Controller;

use App\Entity\Conversation;
use App\Entity\Interaction;
use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use App\Enum\InteractionType;
use App\Repository\ConversationRepository;
use App\Repository\InteractionRepository;
use App\Repository\RegisteredUserRepository;
use App\Repository\MutualLikeRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;

final class InteractionController extends AbstractController
{
    private function sendLikeEmail(RegisteredUser $fromUser, RegisteredUser $toUser, MailerInterface $mailer): void
    {
        $preference = $toUser->getPreference();

        if ($preference !== null && $preference->isMailNotification() && $preference->isNotifLike()) {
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

    private function sendMatchEmail(RegisteredUser $fromUser, RegisteredUser $toUser, MailerInterface $mailer): void
    {
        $preference = $toUser->getPreference();

        if ($preference !== null && $preference->isMailNotification() && $preference->isNotifMatch()) {
            try {
                $email = (new TemplatedEmail())
                    ->from(new Address('no-reply@appdating.com', 'Flirty'))
                    ->to($toUser->getEmail())
                    ->subject('Nouveau match')
                    ->htmlTemplate('mail/new_match.html.twig')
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
        MutualLikeRepository $mutualLikeRepository,
        ConversationRepository $conversationRepository,
        NotificationService $notificationService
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

        $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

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

        $interaction = new Interaction();
        $interaction->setFromUser($fromUser);
        $interaction->setToUser($toUser);
        $interaction->setType($interactionType);
        $entityManager->persist($interaction);

        if ($interactionType === InteractionType::LIKE) {
            // Notification like
            $notificationService->notifyLike($fromUser, $toUser);
            $this->sendLikeEmail($fromUser, $toUser, $mailer);

            $reverseLike = $interactionRepository->findReverseLike($toUser, $fromUser);

            if ($reverseLike) {
                $existingMatch = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);

                if (!$existingMatch) {
                    $match = new MutualLike();
                    $match->setUser1($fromUser);
                    $match->setUser2($toUser);
                    $match->setDate(new \DateTime());

                    $entityManager->persist($match);

                    $existingConversation = $conversationRepository->findBetween($fromUser, $toUser);

                    if (!$existingConversation) {
                        $userA = $fromUser;
                        $userB = $toUser;

                        if ($userA->getId() > $userB->getId()) {
                            [$userA, $userB] = [$userB, $userA];
                        }

                        $conversation = new Conversation();
                        $conversation->setUser1($userA);
                        $conversation->setUser2($userB);

                        $entityManager->persist($conversation);
                    }

                    $entityManager->flush();

                    // Notification match
                    $notificationService->notifyMatch($fromUser, $toUser);
                    $this->sendMatchEmail($fromUser, $toUser, $mailer);
                    $this->sendMatchEmail($toUser, $fromUser, $mailer);
                }
            }

        }

        $entityManager->flush();

        $matchNow = $mutualLikeRepository->findMatchBetween($fromUser, $toUser);
        $conversationNow = $conversationRepository->findBetween($fromUser, $toUser);

        return new JsonResponse([
            'status' => 'success',
            'message' => 'Interaction enregistrée',
            'type' => $type,
            'matched' => $matchNow !== null,
            'conversationCreated' => $conversationNow !== null,
            'conversationId' => $conversationNow?->getId(),
        ]);
    }
}
