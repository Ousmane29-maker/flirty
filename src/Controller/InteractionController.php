<?php
namespace App\Controller;

use App\Entity\Interaction;
use App\Entity\RegisteredUser;
use App\Enum\InteractionType;
use App\Repository\RegisteredUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Attribute\Route;

final class InteractionController extends AbstractController {

    private function sendLikeEmail(RegisteredUser $fromUser, RegisteredUser $toUser, MailerInterface $mailer): void
    {
        $preference = $toUser->getPreference();

        if ($preference !== null && $preference->isMailNotification()) {
            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@appdating.com', 'AppDating'))
                ->to($toUser->getEmail())
                ->subject('Nouveau message reçu')
                ->htmlTemplate('mail/new_like.html.twig')
                ->context([
                    'sender' => $fromUser,
                    'recipient' => $toUser,
                ]);

            $mailer->send($email);
        }
    }

    #[Route('/interaction/{id}/{type}', name: 'app_interaction', methods: ['POST'])]
    public function handleInteraction(int $id, string $type, RegisteredUserRepository $userRepository, EntityManagerInterface $entityManager,
                                      MailerInterface $mailer): JsonResponse {
        /** @var RegisteredUser $fromUser */
        $fromUser = $this->getUser();
        $toUser = $userRepository->find($id);

        if (!$fromUser || !$toUser) {
            return new JsonResponse(['error' => 'Utilisateur non trouvé'], 404);
        }

        // Créer l'interaction
        $interaction = new Interaction();
        $interaction->setFromUser($fromUser);
        $interaction->setToUser($toUser);
        if ($type === 'pass') {
            $interaction->setType(InteractionType::PASS);
        } elseif ($type === 'like') {
            $interaction->setType(InteractionType::LIKE);
            $this->sendLikeEmail($fromUser, $toUser, $mailer);
        } else {
            return new JsonResponse(['error' => 'Type invalide'], 400);
        }

        $entityManager->persist($interaction);
        $entityManager->flush();

        return new JsonResponse(
            ['status' => 'success',
            'message' => 'Interaction enregistrée',
            'type' => $type
            ]);
    }
}
