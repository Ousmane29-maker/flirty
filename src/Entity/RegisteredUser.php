<?php

namespace App\Entity;

use App\Enum\Gender;
use App\Repository\RegisteredUserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: RegisteredUserRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse email est déjà utilisée.', entityClass: User::class)]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà utilisé.', entityClass: User::class)]
class RegisteredUser extends User
{

    #[ORM\Column(length: 255)]
    private ?string $status = null;

    #[ORM\Column(nullable: true, enumType: Gender::class)]
    private ?Gender $gender = null;

    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    private ?\DateTime $birth_date = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $city = null;

    #[ORM\Column(name: "zip_code", length: 255, nullable: true)]
    private ?string $zipCode = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $latitude = null;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $longitude = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $presentation = null;

    #[ORM\Column(options: ['default' => true])]
    private bool $visible = true;

    /**
     * @var Collection<int, Picture>
     */
    #[ORM\OneToMany(targetEntity: Picture::class, mappedBy: 'user')]
    #[ORM\OrderBy(['createdAt' => 'DESC'])]
    private Collection $pictures;

    #[ORM\OneToOne(mappedBy: 'user', cascade: ['persist', 'remove'])]
    private ?Preference $preference = null;

    /**
     * @var Collection<int, Conversation>
     */
    #[ORM\OneToMany(targetEntity: Conversation::class, mappedBy: 'user1')]
    private Collection $conversations;

    /**
     * @var Collection<int, Report>
     */
    #[ORM\OneToMany(targetEntity: Report::class, mappedBy: 'transmitter')]
    private Collection $reports;

    /**
     * @var Collection<int, CenterOfInterest>
     */
    #[ORM\ManyToMany(targetEntity: CenterOfInterest::class, inversedBy: 'users')]
    #[ORM\JoinTable(name: 'user_center_of_interest')]
    private Collection $centerOfInterests;

    /**
     * @var Collection<int, MutualLike>
     */
    #[ORM\OneToMany(targetEntity: MutualLike::class, mappedBy: 'user1')]
    private Collection $mutualLikes;

    /**
     * @var Collection<int, Interaction>
     */
    #[ORM\OneToMany(targetEntity: Interaction::class, mappedBy: 'fromUser', orphanRemoval: true)]
    private Collection $showInterests;



    public function __construct()
    {
        $this->pictures = new ArrayCollection();
        $this->conversations = new ArrayCollection();
        $this->reports = new ArrayCollection();
        $this->centerOfInterests = new ArrayCollection();
        $this->mutualLikes = new ArrayCollection();
        $this->showInterests = new ArrayCollection();
    }


    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getGender(): ?Gender
    {
        return $this->gender;
    }

    public function setGender(?Gender $gender): static
    {
        $this->gender = $gender;

        return $this;
    }

    public function getBirthDate(): ?\DateTime
    {
        return $this->birth_date;
    }

    public function setBirthDate(?\DateTime $birth_date): static
    {
        $this->birth_date = $birth_date;

        return $this;
    }

    public function getCity(): ?string
    {
        return $this->city;
    }

    public function setCity(?string $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getZipCode(): ?string
    {
        return $this->zipCode;
    }

    public function setZipCode(?string $zipCode): static
    {
        $this->zipCode = $zipCode;

        return $this;
    }

    public function getPresentation(): ?string
    {
        return $this->presentation;
    }

    public function setPresentation(?string $presentation): static
    {
        $this->presentation = $presentation;

        return $this;
    }

    public function isVisible(): bool
    {
        return $this->visible;
    }

    public function setVisible(bool $visible): static
    {
        $this->visible = $visible;

        return $this;
    }

    /**
     * @return Collection<int, Picture>
     */
    public function getPictures(): Collection
    {
        return $this->pictures;
    }

    public function addPicture(Picture $picture): static
    {
        if (!$this->pictures->contains($picture)) {
            $this->pictures->add($picture);
            $picture->setUser($this);
        }

        return $this;
    }

    public function removePicture(Picture $picture): static
    {
        if ($this->pictures->removeElement($picture)) {
            // set the owning side to null (unless already changed)
            if ($picture->getUser() === $this) {
                $picture->setUser(null);
            }
        }

        return $this;
    }

    public function getProfilePicture(): ?Picture
    {
        foreach ($this->pictures as $picture) {
            if ($picture->isProfilePicture()) {
                return $picture;
            }
        }

        return $this->pictures->first() ?: null;
    }


    public function getPreference(): ?Preference
    {
        return $this->preference;
    }

    public function setPreference(Preference $preference): static
    {
        // set the owning side of the relation if necessary
        if ($preference->getUser() !== $this) {
            $preference->setUser($this);
        }

        $this->preference = $preference;

        return $this;
    }

    /**
     * @return Collection<int, Conversation>
     */
    public function getConversations(): Collection
    {
        return $this->conversations;
    }

    public function addConversation(Conversation $conversation): static
    {
        if (!$this->conversations->contains($conversation)) {
            $this->conversations->add($conversation);
        }
        return $this;
    }

    public function removeConversation(Conversation $conversation): static
    {
        if ($this->conversations->removeElement($conversation)) {
            // set the owning side to null (unless already changed)
            if ($conversation->getUser1() === $this) {
                $conversation->setUser1(null);
            }
            if ($conversation->getUser2() === $this) {
                $conversation->setUser2(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Report>
     */
    public function getReports(): Collection
    {
        return $this->reports;
    }

    public function addReport(Report $report): static
    {
        if (!$this->reports->contains($report)) {
            $this->reports->add($report);
            $report->setTransmitter($this);
        }

        return $this;
    }

    public function removeReport(Report $report): static
    {
        if ($this->reports->removeElement($report)) {
            // set the owning side to null (unless already changed)
            if ($report->getTransmitter() === $this) {
                $report->setTransmitter(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, CenterOfInterest>
     */
    public function getCenterOfInterests(): Collection
    {
        return $this->centerOfInterests;
    }

    public function addCenterOfInterest(CenterOfInterest $centerOfInterest): static
    {
        if (!$this->centerOfInterests->contains($centerOfInterest)) {
            $this->centerOfInterests->add($centerOfInterest);
        }
        return $this;
    }

    public function removeCenterOfInterest(CenterOfInterest $centerOfInterest): static
    {
        $this->centerOfInterests->removeElement($centerOfInterest);
        return $this;
    }

    /**
     * @return Collection<int, MutualLike>
     */
    public function getMutualLikes(): Collection
    {
        return $this->mutualLikes;
    }

    public function addMutualLike(MutualLike $mutualLike): static
    {
        if (!$this->mutualLikes->contains($mutualLike)) {
            $this->mutualLikes->add($mutualLike);
            $mutualLike->setUser1($this);
        }

        return $this;
    }

    public function removeMutualLike(MutualLike $mutualLike): static
    {
        if ($this->mutualLikes->removeElement($mutualLike)) {
            // set the owning side to null (unless already changed)
            if ($mutualLike->getUser1() === $this) {
                $mutualLike->setUser1(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Interaction>
     */
    public function getShowInterests(): Collection
    {
        return $this->showInterests;
    }

    public function addShowInterest(Interaction $showInterest): static
    {
        if (!$this->showInterests->contains($showInterest)) {
            $this->showInterests->add($showInterest);
            $showInterest->setFromUser($this);
        }

        return $this;
    }

    public function removeShowInterest(Interaction $showInterest): static
    {
        if ($this->showInterests->removeElement($showInterest)) {
            // set the owning side to null (unless already changed)
            if ($showInterest->getFromUser() === $this) {
                $showInterest->setFromUser(null);
            }
        }

        return $this;
    }


    public function getLatitude(): ?float
    {
        return $this->latitude;
    }

    public function setLatitude(?float $latitude): static
    {
        $this->latitude = $latitude;
        return $this;
    }

    public function getLongitude(): ?float
    {
        return $this->longitude;
    }

    public function setLongitude(?float $longitude): static
    {
        $this->longitude = $longitude;
        return $this;
    }


}
