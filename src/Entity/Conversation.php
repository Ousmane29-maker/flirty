<?php

namespace App\Entity;

use App\Repository\ConversationRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ConversationRepository::class)]
#[ORM\Table(name: 'conversation')]
#[ORM\UniqueConstraint(name: 'uniq_conversation_users', columns: ['user1_id', 'user2_id'])]
class Conversation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: RegisteredUser::class, inversedBy: 'conversations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $user1 = null;

    #[ORM\ManyToOne(targetEntity: RegisteredUser::class, inversedBy: 'conversations')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $user2 = null;

    /**
     * @var Collection<int, Message>
     */
    #[ORM\OneToMany(targetEntity: Message::class, mappedBy: 'conversation', cascade: ['persist'], orphanRemoval: true)]
    private Collection $messages;

    /**
     * @var Collection<int, Report>
     */
    #[ORM\OneToMany(targetEntity: Report::class, mappedBy: 'conversation')]
    private Collection $reports;

    #[ORM\ManyToOne(targetEntity: RegisteredUser::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?RegisteredUser $blockedBy = null;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
        $this->reports = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser1(): ?RegisteredUser
    {
        return $this->user1;
    }

    public function setUser1(?RegisteredUser $user1): static
    {
        $this->user1 = $user1;

        return $this;
    }

    public function getUser2(): ?RegisteredUser
    {
        return $this->user2;
    }

    public function setUser2(?RegisteredUser $user2): static
    {
        $this->user2 = $user2;

        return $this;
    }

    /**
     * @return Collection<int, Message>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(Message $message): static
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setConversation($this);
        }

        return $this;
    }

    public function removeMessage(Message $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getConversation() === $this) {
                $message->setConversation(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    public function addReport(Report $report): static
    {
        if (!$this->reports->contains($report)) {
            $this->reports->add($report);
            $report->setConversation($this);
        }

        return $this;
    }

    public function removeReport(Report $report): static
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getConversation() === $this) {
                $report->setConversation(null);
            }
        }

        return $this;
    }

    public function getBlockedBy(): ?RegisteredUser
    {
        return $this->blockedBy;
    }

    public function setBlockedBy(?RegisteredUser $blockedBy): static
    {
        $this->blockedBy = $blockedBy;
        return $this;
    }

    public function isBlockedBy(RegisteredUser $user): bool
    {
        return $this->blockedBy !== null && $this->blockedBy === $user;
    }

    public function isBlocked(): bool
    {
        return $this->blockedBy !== null;
    }

}
