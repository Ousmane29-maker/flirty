<?php

namespace App\Entity;

use App\Repository\UnregisteredUserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UnregisteredUserRepository::class)]
class UnregisteredUser extends Person
{
    /**
     * @var Collection<int, document>
     */
    #[ORM\OneToMany(targetEntity: document::class, mappedBy: 'unregisteredUser', orphanRemoval: true)]
    private Collection $documents;

    public function __construct()
    {
        $this->documents = new ArrayCollection();
    }

    /**
     * @return Collection<int, document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setUnregisteredUser($this);
        }

        return $this;
    }

    public function removeDocument(document $document): static
    {
        if ($this->documents->removeElement($document)) {
            // set the owning side to null (unless already changed)
            if ($document->getUnregisteredUser() === $this) {
                $document->setUnregisteredUser(null);
            }
        }

        return $this;
    }
}
