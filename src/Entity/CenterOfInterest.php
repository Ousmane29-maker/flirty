<?php

namespace App\Entity;

use App\Repository\CenterOfInterestRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CenterOfInterestRepository::class)]
class CenterOfInterest
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private ?string $name = null;

    /**
     * @var Collection<int, RegisteredUser>
     */
    #[ORM\ManyToMany(targetEntity: RegisteredUser::class, mappedBy: 'centerOfInterests')]
    private Collection $users;

    public function __construct()
    {
        $this->users = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return Collection<int, RegisteredUser>
     */
    public function getUsers(): Collection
    {
        return $this->users;
    }

    public function addUser(RegisteredUser $user): static
    {
        if (!$this->users->contains($user)) {
            $this->users->add($user);
            $user->addCenterOfInterest($this);
        }
        return $this;
    }

    public function removeUser(RegisteredUser $user): static
    {
        if ($this->users->removeElement($user)) {
            $user->removeCenterOfInterest($this);
        }
        return $this;
    }
}
