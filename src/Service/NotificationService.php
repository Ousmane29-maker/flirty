<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\RegisteredUser;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class NotificationService
{
    public function __construct(
        private EntityManagerInterface $em,
        private MailerInterface        $mailer,
        private UrlGeneratorInterface  $urlGenerator,
    ) {}

    // ── Public API ───────────────────────────────────────────────

    public function notifyLike(RegisteredUser $from, RegisteredUser $to): void
    {
        $link = $this->urlGenerator->generate(
            'app_likes_received',
            [],
            UrlGeneratorInterface::ABSOLUTE_PATH
        );

        $this->create(
            $to,
            Notification::TYPE_LIKE,
            sprintf('%s a aimé votre profil ❤️', $from->getPseudo()),
            $link
        );

        $this->maybeSendMail(
            $to,
            sprintf('%s a aimé votre profil sur Flirty', $from->getPseudo()),
            'mail/notification_like.html.twig',
            ['from' => $from, 'to' => $to]
        );
    }

    public function notifyMatch(RegisteredUser $user1, RegisteredUser $user2): void
    {
        // Notifier les deux utilisateurs
        foreach ([[$user1, $user2], [$user2, $user1]] as [$recipient, $other]) {
            $link = $this->urlGenerator->generate(
                'app_conversation_show',
                ['id' => $other->getId()],
                UrlGeneratorInterface::ABSOLUTE_PATH
            );

            $this->create(
                $recipient,
                Notification::TYPE_MATCH,
                sprintf('Vous avez un match avec %s 🎉', $other->getPseudo()),
                $link
            );

            $this->maybeSendMail(
                $recipient,
                sprintf('Nouveau match avec %s sur Flirty !', $other->getPseudo()),
                'mail/notification_match.html.twig',
                ['recipient' => $recipient, 'other' => $other]
            );
        }
    }

    public function notifyMessage(RegisteredUser $from, RegisteredUser $to): void
    {
        $link = $this->urlGenerator->generate(
            'app_conversation_show',
            ['id' => $from->getId()],
            UrlGeneratorInterface::ABSOLUTE_PATH
        );

        $this->create(
            $to,
            Notification::TYPE_MESSAGE,
            sprintf('%s vous a envoyé un message 💬', $from->getPseudo()),
            $link
        );

        $this->maybeSendMail(
            $to,
            sprintf('Nouveau message de %s sur Flirty', $from->getPseudo()),
            'mail/notification_message.html.twig',
            ['from' => $from, 'to' => $to]
        );
    }

    // ── Private helpers ──────────────────────────────────────────

    private function create(
        RegisteredUser $recipient,
        string         $type,
        string         $message,
        ?string        $link = null
    ): void {
        $notif = new Notification();
        $notif->setRecipient($recipient);
        $notif->setType($type);
        $notif->setMessage($message);
        $notif->setLink($link);

        $this->em->persist($notif);
        $this->em->flush();
    }

    private function maybeSendMail(
        RegisteredUser $recipient,
        string         $subject,
        string         $template,
        array          $context
    ): void {
        $pref = $recipient->getPreference();
        if ($pref === null || !$pref->isMailNotification()) {
            return;
        }

        try {
            $email = (new TemplatedEmail())
                ->from(new Address('no-reply@flirty.com', 'Flirty'))
                ->to($recipient->getEmail())
                ->subject($subject)
                ->htmlTemplate($template)
                ->context($context);

            $this->mailer->send($email);
        } catch (\Throwable) {
            // Ne pas bloquer l'app si le mail échoue
        }
    }
}
