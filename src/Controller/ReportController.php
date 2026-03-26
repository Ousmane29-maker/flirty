<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Entity\Report;
use App\Enum\ReportType;
use App\Repository\RegisteredUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Entity\Report;
use App\Entity\Conversation;
use App\Enum\ReportType;
use App\Repository\ConversationRepository;

final class ReportController extends AbstractController
{
   #[Route('/api/report/{type}/{id}', name: 'api_report_submit', methods: ['POST'])]
   public function submitReport(
       string $type,
       int $id,
       Request $request,
       EntityManagerInterface $em,
       RegisteredUserRepository $userRepo,
       ConversationRepository $conversationRepo
   ): JsonResponse {
       /** @var RegisteredUser|null $author */
       $author = $this->getUser();
       if (!$author instanceof RegisteredUser) {
           return new JsonResponse(['success' => false, 'message' => 'Utilisateur non authentifié'], 401);
       }

       $data = json_decode($request->getContent(), true);
       $description = trim($data['description'] ?? '');

       if ($description === '') {
           return new JsonResponse(['success' => false, 'message' => 'Description obligatoire'], 400);
       }

       $report = new Report();
       $report->setDescription($description);
       $report->setDate(new \DateTime());
       $report->setTransmitter($author);
       $report->setStatus('pending');

       if ($type === 'user') {
           $concern = $userRepo->find($id);
           if (!$concern instanceof RegisteredUser) {
               return new JsonResponse(['success' => false, 'message' => 'Utilisateur introuvable'], 404);
           }

           $report->setType(ReportType::USER);
           $report->setConcern($concern);
       } elseif ($type === 'conversation') {
           $conversation = $conversationRepo->find($id);
           if (!$conversation) {
               return new JsonResponse(['success' => false, 'message' => 'Conversation introuvable'], 404);
           }

           $otherUser = null;
           foreach ($conversation->getParticipants() as $participant) {
               if ($participant !== $author) {
                   $otherUser = $participant;
                   break;
               }
           }

           if (!$otherUser instanceof RegisteredUser) {
               return new JsonResponse(['success' => false, 'message' => 'Utilisateur concerné introuvable'], 404);
           }

           $report->setType(ReportType::CONVERSATION);
           $report->setConcern($otherUser);
           $report->setConversation($conversation);
       } else {
           return new JsonResponse(['success' => false, 'message' => 'Type de signalement invalide'], 400);
       }

       $em->persist($report);
       $em->flush();

       return new JsonResponse(['success' => true, 'message' => 'Signalement envoyé']);
   }
}
