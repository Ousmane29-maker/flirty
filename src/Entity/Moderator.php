<?php

namespace App\Entity;

use App\Repository\ModeratorRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ModeratorRepository::class)]
class Moderator extends Person
{
    /**
     * @var Collection<int, document>
     */
    #[ORM\OneToMany(targetEntity: document::class, mappedBy: 'moderator')]
    private Collection $verifDoc;

    /**
     * @var Collection<int, report>
     */
    #[ORM\OneToMany(targetEntity: report::class, mappedBy: 'moderator')]
    private Collection $reportTreatment;

    public function __construct()
    {
        $this->verifDoc = new ArrayCollection();
        $this->reportTreatment = new ArrayCollection();
    }

    /**
     * @return Collection<int, document>
     */
    public function getVerifDoc(): Collection
    {
        return $this->verifDoc;
    }

    public function addVerifDoc(document $verifDoc): static
    {
        if (!$this->verifDoc->contains($verifDoc)) {
            $this->verifDoc->add($verifDoc);
            $verifDoc->setModerator($this);
        }

        return $this;
    }

    public function removeVerifDoc(document $verifDoc): static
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
     * @return Collection<int, report>
     */
    public function getReportTreatment(): Collection
    {
        return $this->reportTreatment;
    }

    public function addReportTreatment(report $reportTreatment): static
    {
        if (!$this->reportTreatment->contains($reportTreatment)) {
            $this->reportTreatment->add($reportTreatment);
            $reportTreatment->setModerator($this);
        }

        return $this;
    }

    public function removeReportTreatment(report $reportTreatment): static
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
