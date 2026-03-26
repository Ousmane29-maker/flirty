<?php

namespace App\Entity;

use App\Enum\ReportType;
use App\Repository\ReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Doctrine\DBAL\Types\Types;
use App\Entity\Conversation;

#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: ReportType::class)]
    private ?ReportType $type = null;

    #[ORM\Column(type: Types::TEXT)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $date = null;

    #[ORM\ManyToOne(inversedBy: 'reportTreatment')]
    private ?Moderator $moderator = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $transmitter = null;

    #[ORM\ManyToOne(inversedBy: 'reports')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $concern = null;

    #[ORM\ManyToOne(targetEntity: Conversation::class, inversedBy: 'reports')]
    #[ORM\JoinColumn(nullable: true)]
    private ?Conversation $conversation = null;

    #[ORM\Column(length: 30)]
    private string $status = 'pending'; // pending / treated

    #[ORM\Column(length: 30, nullable: true)]
    private ?string $decision = null; // blocked / dismissed

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $decisionReason = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $processedAt = null;


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?ReportType
    {
        return $this->type;
    }

    public function setType(ReportType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getDate(): ?\DateTime
    {
        return $this->date;
    }

    public function setDate(\DateTime $date): static
    {
        $this->date = $date;

        return $this;
    }

    public function getModerator(): ?Moderator
    {
        return $this->moderator;
    }

    public function setModerator(?Moderator $moderator): static
    {
        $this->moderator = $moderator;

        return $this;
    }

    public function getTransmitter(): ?RegisteredUser
    {
        return $this->transmitter;
    }

    public function setTransmitter(?RegisteredUser $transmitter): static
    {
        $this->transmitter = $transmitter;

        return $this;
    }

    public function getConcern(): ?RegisteredUser
    {
        return $this->concern;
    }

    public function setConcern(?RegisteredUser $concern): static
    {
        $this->concern = $concern;

        return $this;
    }

    public function getConversation(): ?Conversation
    {
        return $this->conversation;
    }

    public function setConversation(?Conversation $conversation): static
    {
        $this->conversation = $conversation;
        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;
        return $this;
    }

    public function getDecision(): ?string
    {
        return $this->decision;
    }

    public function setDecision(?string $decision): static
    {
        $this->decision = $decision;
        return $this;
    }

    public function getDecisionReason(): ?string
    {
        return $this->decisionReason;
    }

    public function setDecisionReason(?string $decisionReason): static
    {
        $this->decisionReason = $decisionReason;
        return $this;
    }

    public function getProcessedAt(): ?\DateTimeImmutable
    {
        return $this->processedAt;
    }

    public function setProcessedAt(?\DateTimeImmutable $processedAt): static
    {
        $this->processedAt = $processedAt;
        return $this;
    }

}
