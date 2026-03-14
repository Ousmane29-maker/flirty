<?php

namespace App\Repository;

use App\Entity\MutualLike;
use App\Entity\RegisteredUser;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<MutualLike>
 */
class MutualLikeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MutualLike::class);
    }

    public function findMatchBetween(RegisteredUser $a, RegisteredUser $b): ?MutualLike
    {
        return $this->createQueryBuilder('m')
            ->where('(m.user1 = :a AND m.user2 = :b) OR (m.user1 = :b AND m.user2 = :a)')
            ->setParameter('a', $a)
            ->setParameter('b', $b)
            ->getQuery()
            ->getOneOrNullResult();
    }



}
