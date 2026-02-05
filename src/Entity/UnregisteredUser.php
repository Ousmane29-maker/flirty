<?php

namespace App\Entity;

use App\Repository\UnregisteredUserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\HttpFoundation\File\UploadedFile;

#[ORM\Entity(repositoryClass: UnregisteredUserRepository::class)]
#[UniqueEntity(fields: ['email'], message: 'Cette adresse email est déjà utilisée.', entityClass: User::class)]
#[UniqueEntity(fields: ['pseudo'], message: 'Ce pseudo est déjà utilisé.', entityClass: User::class)]
class UnregisteredUser extends User
{
    /**
     * @var Collection<int, Document>
     */
    #[ORM\OneToMany(targetEntity: Document::class, mappedBy: 'unregisteredUser', orphanRemoval: true)]
    private Collection $documents;

    public function __construct()
    {
        $this->documents = new ArrayCollection();
    }

    /**
     * @return Collection<int, Document>
     */
    public function getDocuments(): Collection
    {
        return $this->documents;
    }

    public function addDocument(Document $document): static
    {
        if (!$this->documents->contains($document)) {
            $this->documents->add($document);
            $document->setUnregisteredUser($this);
        }

        return $this;
    }

    public function removeDocument(Document $document): static
    {
        if ($this->documents->removeElement($document)) {
            // set the owning side to null (unless already changed)
            if ($document->getUnregisteredUser() === $this) {
                $document->setUnregisteredUser(null);
            }
        }

        return $this;
    }



    /**
     * Génère le nom du fichier pour un document uploadé
     * @param UploadedFile $file
     * @param int $index
     * @param int $totalDocuments
     * @return string
     */
    public function generateDocumentFilename(UploadedFile $file, int $index = 0, int $totalDocuments = 1): string
    {
        $part = $totalDocuments > 1 ? '_part' . ($index + 1) : '';
        return 'user' . $this->getId() . '_IDdocument' . $part . '.' . $file->guessExtension();
    }


    /**
     * Ajoute tout les documents sélectionnes dans la base de donnée
     * @param array $files
     * @param string $uploadDirectory chemin de l'endroit où vont être stockés les fichiers
     * @param EntityManagerInterface $em gère la synchronisation avec la base de donnée
     * @return void
     */
    public function addIdentityDocuments(array $files, string $uploadDirectory, EntityManagerInterface $em): void
    {
        foreach ($files as $index => $file) {
            $filename = $this->generateDocumentFilename($file, $index, count($files));

            // Déplacer le fichier sur le serveur
            $file->move($uploadDirectory, $filename);

            // Créer l'entité Document et la relier à l'utilisateur
            $document = new Document();
            $document->setPath($filename);
            $document->setUnregisteredUser($this);
            $this->addDocument($document);

            $em->persist($document);
        }
        $em->flush();
    }

}
