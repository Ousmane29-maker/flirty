<?php

namespace App\Entity;

use App\Enum\InteractionType;
use App\Repository\InteractionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InteractionRepository::class)]
class Interaction
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'interactions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $fromUser = null;

    #[ORM\ManyToOne(inversedBy: 'interactions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $toUser = null;

    #[ORM\Column(nullable: false, enumType: InteractionType::class)]
    private InteractionType $type;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFromUser(): ?RegisteredUser
    {
        return $this->fromUser;
    }

    public function setFromUser(?RegisteredUser $fromUser): static
    {
        $this->fromUser = $fromUser;

        return $this;
    }

    public function getToUser(): ?RegisteredUser
    {
        return $this->toUser;
    }

    public function setToUser(?RegisteredUser $toUser): static
    {
        $this->toUser = $toUser;

        return $this;
    }

    public function getType(): InteractionType
    {
        return $this->type;
    }

    public function setType(InteractionType $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }
}
