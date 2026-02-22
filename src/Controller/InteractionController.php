<?php
namespace App\Controller;

use App\Entity\Interaction;
use App\Entity\RegisteredUser;
use App\Enum\InteractionType;
use App\Repository\RegisteredUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class InteractionController extends AbstractController {
    #[Route('/interaction/{id}/{type}', name: 'app_interaction', methods: ['POST'])]
    public function handleInteraction(int $id, string $type, RegisteredUserRepository $userRepository, EntityManagerInterface $entityManager): JsonResponse {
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
            // ToDo : Like Logic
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
