<?php

namespace App\Entity;

use App\Repository\ModeratorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: ModeratorRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse email est déjà utilisée.', entityClass: User::class)]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà utilisé.', entityClass: User::class)]
class Moderator extends User
{
    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'moderator')]
    private Collection $verifDoc;

    /**
     * @var Collection<int, Report>
     */
    #[ORM\OneToMany(targetEntity: Report::class, mappedBy: 'moderator')]
    private Collection $reportTreatment;

    public function __construct()
    {
        $this->verifDoc = new ArrayCollection();
        $this->reportTreatment = new ArrayCollection();
    }

    /**
     * @return Collection<int, Document>
     */
    public function getVerifDoc(): Collection
    {
        return $this->verifDoc;
    }

    public function addVerifDoc(Document $verifDoc): static
    {
        if (!$this->verifDoc->contains($verifDoc)) {
            $this->verifDoc->add($verifDoc);
            $verifDoc->setModerator($this);
        }

        return $this;
    }

    public function removeVerifDoc(Document $verifDoc): static
    {
        if ($this->verifDoc->removeElement($verifDoc)) {
            // set the owning side to null (unless already changed)
            if ($verifDoc->getModerator() === $this) {
                $verifDoc->setModerator(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReportTreatment(): Collection
    {
        return $this->reportTreatment;
    }

    public function addReportTreatment(Report $reportTreatment): static
    {
        if (!$this->reportTreatment->contains($reportTreatment)) {
            $this->reportTreatment->add($reportTreatment);
            $reportTreatment->setModerator($this);
        }

        return $this;
    }

    public function removeReportTreatment(Report $reportTreatment): static
    {
        if ($this->reportTreatment->removeElement($reportTreatment)) {
            // set the owning side to null (unless already changed)
            if ($reportTreatment->getModerator() === $this) {
                $reportTreatment->setModerator(null);
            }
        }

        return $this;
    }
}
