<?php

namespace App\Controller;

use App\Entity\RegisteredUser;
use App\Entity\Report;
use App\Enum\ReportType;
use App\Repository\ConversationRepository;
use App\Repository\RegisteredUserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ReportController extends AbstractController
{
    #[Route('/api/report/{type}/{id}', name: 'api_report', methods: ['POST'], requirements: ['type' => 'user|conversation'])]
    public function report(
        string $type,
        int $id,
        Request $request,
        EntityManagerInterface $em,
        RegisteredUserRepository $userRepo,
        ConversationRepository $convRepo
    ): JsonResponse {
        /** @var RegisteredUser $me */
        $me = $this->getUser();
        if (!$me instanceof RegisteredUser) {
            return $this->json(['error' => 'Non authentifié'], 401);
        }

        $concern = $userRepo->find($id);
        if (!$concern || $concern === $me) {
            return $this->json(['error' => 'Utilisateur introuvable'], 404);
        }

        $data        = json_decode($request->getContent(), true);
        $reason      = trim((string)($data['reason'] ?? ''));
        $description = trim((string)($data['description'] ?? ''));

        if ($reason === '') {
            return $this->json(['error' => 'Veuillez choisir une raison'], 400);
        }

        $reportType = $type === 'conversation' ? ReportType::CONVERSATION : ReportType::USER;

        $existing = $em->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from(Report::class, 'r')
            ->where('r.transmitter = :me AND r.concern = :concern AND r.type = :type AND r.date >= :since')
            ->setParameter('me', $me)
            ->setParameter('concern', $concern)
            ->setParameter('type', $reportType)
            ->setParameter('since', new \DateTime('-24 hours'))
            ->getQuery()
            ->getSingleScalarResult();

        if ($existing > 0) {
            $label = $type === 'conversation' ? 'cette conversation' : 'ce profil';
            return $this->json(['error' => "Vous avez déjà signalé $label récemment"], 429);
        }

        $report = new Report();
        $report->setType($reportType);
        $report->setDescription($reason === 'Autre' ? $description : $reason . ($description ? ' — ' . $description : ''));
        $report->setDate(new \DateTime());
        $report->setTransmitter($me);
        $report->setConcern($concern);

        // ── Associe la conversation si type = conversation ──
        if ($reportType === ReportType::CONVERSATION) {
            $conversation = $convRepo->findBetween($me, $concern);
            if ($conversation) {
                $report->setConversation($conversation);
            }
        }

        $em->persist($report);
        $em->flush();

        return $this->json(['success' => true]);
    }
}
