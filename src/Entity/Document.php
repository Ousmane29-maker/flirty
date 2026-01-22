<?php

namespace App\Entity;

use App\Repository\DocumentRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DocumentRepository::class)]
class Document
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $path = null;

    #[ORM\ManyToOne(inversedBy: 'documents')]
    #[ORM\JoinColumn(nullable: false)]
    private ?UnregisteredUser $unregisteredUser = null;

    #[ORM\ManyToOne(inversedBy: 'verifDoc')]
    private ?Moderator $moderator = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function setPath(string $path): static
    {
        $this->path = $path;

        return $this;
    }

    public function getUnregisteredUser(): ?UnregisteredUser
    {
        return $this->unregisteredUser;
    }

    public function setUnregisteredUser(?UnregisteredUser $unregisteredUser): static
    {
        $this->unregisteredUser = $unregisteredUser;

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
}
