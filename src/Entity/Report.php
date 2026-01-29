<?php

namespace App\Entity;

use App\Enum\TypeReport;
use App\Repository\ReportRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ReportRepository::class)]
class Report
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(enumType: TypeReport::class)]
    private ?TypeReport $type = null;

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


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getType(): ?TypeReport
    {
        return $this->type;
    }

    public function setType(TypeReport $type): static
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

}
