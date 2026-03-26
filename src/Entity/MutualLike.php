<?php

namespace App\Entity;

use App\Repository\MutualLikeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MutualLikeRepository::class)]
class MutualLike
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTime $date = null;

    #[ORM\ManyToOne(targetEntity: RegisteredUser::class, inversedBy: 'mutualLikes')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $user1 = null;

    #[ORM\ManyToOne(targetEntity: RegisteredUser::class)]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $user2 = null;

    public function __construct()
    {
        $this->date = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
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
}
