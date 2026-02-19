<?php

namespace App\Repository;

use App\Entity\RegisteredUser;
use App\Entity\UnregisteredUser;
use App\Entity\Preference;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;

/**
 * @extends ServiceEntityRepository<UnregisteredUser>
 */
class UnregisteredUserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UnregisteredUser::class);
    }


    public function findUsersWithDocuments(): array
    {
        return $this->createQueryBuilder('u')
            ->leftJoin('u.documents', 'd')
            ->addSelect('d')
            ->orderBy('u.id', 'ASC')
            ->getQuery()
            ->getResult();
    }


    /**
     * Supprime le compte et les documents d'un utilisateur
     */
    public function deleteDocuments(UnregisteredUser $unregisteredUser): EntityManagerInterface
    {
        $em = $this->getEntityManager();
        $filesystem = new Filesystem();

        // Supprimer les documents
        foreach ($unregisteredUser->getDocuments() as $document) {
            $filePath = __DIR__ . '/../../var/uploads/docs/' . $document->getPath();
            // $filePath = $this->getParameter('uploads_docs_dir').'/'.$document->getPath();
            if ($filesystem->exists($filePath)) {
                $filesystem->remove($filePath);
            }
            $em->remove($document);
        }

        $em->remove($unregisteredUser);
        $em->flush();

        return $em;
    }


    /**
     * Valide le compte d'un utilisateur et crée le RegisteredUser qui correspond
     */
    public function approveUser(UnregisteredUser $unregisteredUser): void
    {
        // Création d’un RegisteredUser
        $registeredUser = new RegisteredUser();
        $registeredUser->setEmail($unregisteredUser->getEmail());
        $registeredUser->setPseudo($unregisteredUser->getPseudo());
        $registeredUser->setPassword($unregisteredUser->getPassword());
        $registeredUser->setRoles(['ROLE_USER']);
        $registeredUser->setIsVerified(true);
        $registeredUser->setStatus('active');

        $em = $this->deleteDocuments($unregisteredUser);

        $em->persist($registeredUser);

        // Création des préférences
        $preference = new Preference();
        $preference->setUser($registeredUser);
        $em->persist($preference);

        $em->flush();
    }


}
