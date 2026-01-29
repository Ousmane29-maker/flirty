<?php

namespace App\Entity;

use App\Repository\ShowInterestRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ShowInterestRepository::class)]
class ShowInterest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'showInterests')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $fromUser = null;

    #[ORM\ManyToOne(inversedBy: 'showInterests')]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $toUser = null;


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

}
