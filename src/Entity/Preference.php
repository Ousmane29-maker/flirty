<?php

namespace App\Entity;

use App\Enum\Gender;
use App\Repository\PreferenceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PreferenceRepository::class)]
class Preference
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMin = null;

    #[ORM\Column(nullable: true)]
    private ?int $ageMax = null;

    #[ORM\Column(nullable: true, enumType: Gender::class)]
    private ?Gender $genderType = null;

    #[ORM\Column(nullable: true)]
    private ?int $distanceMax = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $mailNotification = false;

    // Filtre d'affichage des notifs
    #[ORM\Column(options: ['default' => true])]
    private bool $notifMatch = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $notifMessage = true;

    #[ORM\Column(options: ['default' => true])]
    private bool $notifLike = true;

    #[ORM\OneToOne(inversedBy: 'preference', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false)]
    private ?RegisteredUser $user = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAgeMin(): ?int
    {
        return $this->ageMin;
    }

    public function setAgeMin(?int $ageMin): static
    {
        $this->ageMin = $ageMin;

        return $this;
    }

    public function getAgeMax(): ?int
    {
        return $this->ageMax;
    }

    public function setAgeMax(?int $ageMax): static
    {
        $this->ageMax = $ageMax;

        return $this;
    }

    public function getGenderType(): ?Gender
    {
        return $this->genderType;
    }

    public function setGenderType(?Gender $genderType): static
    {
        $this->genderType = $genderType;

        return $this;
    }

    public function getDistanceMax(): ?int
    {
        return $this->distanceMax;
    }

    public function setDistanceMax(?int $distanceMax): static
    {
        $this->distanceMax = $distanceMax;

        return $this;
    }

    public function isMailNotification(): bool
    {
        return $this->mailNotification;
    }

    public function setMailNotification(bool $mailNotification): static
    {
        $this->mailNotification = $mailNotification;

        return $this;
    }

    public function getUser(): ?RegisteredUser
    {
        return $this->user;
    }

    public function setUser(RegisteredUser $user): static
    {
        $this->user = $user;

        return $this;
    }


    public function isNotifMatch(): bool
    {
        return $this->notifMatch;
    }

    public function setNotifMatch(bool $v): static
    {
        $this->notifMatch = $v; return $this;
    }

    public function isNotifMessage(): bool
    {
        return $this->notifMessage;
    }

    public function setNotifMessage(bool $v): static
    {
        $this->notifMessage = $v; return $this;
    }

    public function isNotifLike(): bool
    {
        return $this->notifLike;
    }
    public function setNotifLike(bool $v): static
    {
        $this->notifLike = $v; return $this;
    }
}
