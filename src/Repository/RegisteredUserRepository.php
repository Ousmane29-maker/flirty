<?php

namespace App\Repository;

use App\Entity\Interaction;
use App\Entity\RegisteredUser;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<RegisteredUser>
 */
class RegisteredUserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, RegisteredUser::class);
    }


    /**
     * Fonction principale qui assemble les briques
     */
    public function findRecommendations(RegisteredUser $user, int $limit = 20): array
    {
        $qb = $this->createQueryBuilder('ru');
        $this->excludeInteracted($qb, $user);
        $this->filterByPreferences($qb, $user);

        $qb->andWhere('ru.id != :me')->setParameter('me', $user->getId());
        $qb->setMaxResults($limit);

        return $qb->getQuery()->getResult();
    }

    /**
     * 1. Exclure les profils déjà vus (LIKE, PASS, BLOCK)
     */
    private function excludeInteracted(QueryBuilder $qb, RegisteredUser $user): void
    {
        $em = $this->getEntityManager();

        $subQuery = $em->createQueryBuilder()
            ->select('toUser.id')
            ->from(Interaction::class, 'i')
            ->join('i.toUser', 'toUser')
            ->where('i.fromUser = :me')
            ->getDQL();

        $qb->andWhere($qb->expr()->notIn('ru.id', $subQuery));
    }

    /**
     * 2. Filtrer selon les préférences (Âge, Genre, Ville)
     */
    private function filterByPreferences(QueryBuilder $qb, RegisteredUser $user): void
    {
        $pref = $user->getPreference();
        if (!$pref) return;

        if ($pref->getGenderType()) {
            $qb->andWhere('ru.gender = :targetGender')
                ->setParameter('targetGender', $pref->getGenderType());
        }
        if ($pref->getAgeMin()) {
            $dateLimitMin = new \DateTime("-{$pref->getAgeMin()} years");
            $qb->andWhere('ru.birth_date <= :dateLimitMin')
                ->setParameter('dateLimitMin', $dateLimitMin);
        }

        if ($pref->getAgeMax()) {
            $dateLimitMax = new \DateTime("-{$pref->getAgeMax()} years");
            $qb->andWhere('ru.birth_date >= :dateLimitMax')
                ->setParameter('dateLimitMax', $dateLimitMax);
        }


        if ($user->getCity()) {
            // ToDo
        }
    }


    //    /**
    //     * @return RegisteredUser[] Returns an array of RegisteredUser objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?RegisteredUser
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

}
