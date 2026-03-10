<?php

namespace App\Repository;

use App\Entity\Interaction;
use App\Enum\InteractionType;
use App\Entity\RegisteredUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Interaction>
 */
class InteractionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Interaction::class);
    }

    //    /**
    //     * @return ShowInterest[] Returns an array of ShowInterest objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('s.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?ShowInterest
    //    {
    //        return $this->createQueryBuilder('s')
    //            ->andWhere('s.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    public function findExisting(RegisteredUser $from, RegisteredUser $to, InteractionType $type): ?Interaction
    {
        return $this->createQueryBuilder('i')
            ->andWhere('i.fromUser = :from')
            ->andWhere('i.toUser = :to')
            ->andWhere('i.type = :type')
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->setParameter('type', $type)
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findReverseLike(RegisteredUser $from, RegisteredUser $to): ?Interaction
    {
        return $this->findExisting($from, $to, InteractionType::LIKE);
    }

    public function findLikedByUser(RegisteredUser $user): array
    {
        return $this->createQueryBuilder('i')
            ->innerJoin('i.toUser', 'u')
            ->addSelect('u')
            ->andWhere('i.fromUser = :me')
            ->andWhere('i.type = :type')
            ->setParameter('me', $user)
            ->setParameter('type', InteractionType::LIKE)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findUsersWhoLiked(RegisteredUser $user): array
    {
        return $this->createQueryBuilder('i')
            ->innerJoin('i.fromUser', 'u')
            ->addSelect('u')
            ->andWhere('i.toUser = :me')
            ->andWhere('i.type = :type')
            ->setParameter('me', $user)
            ->setParameter('type', InteractionType::LIKE)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findPassedByUser(RegisteredUser $user): array
    {
        return $this->createQueryBuilder('i')
            ->innerJoin('i.toUser', 'u')
            ->addSelect('u')
            ->andWhere('i.fromUser = :me')
            ->andWhere('i.type = :type')
            ->setParameter('me', $user)
            ->setParameter('type', InteractionType::PASS)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
