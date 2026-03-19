<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private UrlGeneratorInterface  $urlGenerator,
    ) {}

    public function notifyLike(RegisteredUser $from, RegisteredUser $to): void
    {
        $pref = $to->getPreference();
        if ($pref && !$pref->isNotifLike()) return;

        $link = $this->urlGenerator->generate('app_likes_received', [], UrlGeneratorInterface::ABSOLUTE_PATH);
        $this->create($to, Notification::TYPE_LIKE, sprintf('%s a aimé votre profil', $from->getPseudo()), $link);
    }

    public function notifyMatch(RegisteredUser $user1, RegisteredUser $user2): void
    {
        foreach ([[$user1, $user2], [$user2, $user1]] as [$recipient, $other]) {
            $pref = $recipient->getPreference();
            if ($pref && !$pref->isNotifMatch()) continue;

            $link = $this->urlGenerator->generate('app_conversation_show', ['id' => $other->getId()], UrlGeneratorInterface::ABSOLUTE_PATH);
            $this->create($recipient, Notification::TYPE_MATCH, sprintf('Vous avez un match avec %s', $other->getPseudo()), $link);
        }
    }

    public function notifyMessage(RegisteredUser $from, RegisteredUser $to): void
    {
        $pref = $to->getPreference();
        if ($pref && !$pref->isNotifMessage()) return;

        $link = $this->urlGenerator->generate('app_conversation_show', ['id' => $from->getId()], UrlGeneratorInterface::ABSOLUTE_PATH);
        $this->create($to, Notification::TYPE_MESSAGE, sprintf('%s vous a envoyé un message', $from->getPseudo()), $link);
    }

    private function create(RegisteredUser $recipient, string $type, string $message, ?string $link = null): void
    {
        $notif = new Notification();
        $notif->setRecipient($recipient);
        $notif->setType($type);
        $notif->setMessage($message);
        $notif->setLink($link);

        $this->em->persist($notif);
        $this->em->flush();
    }
}
