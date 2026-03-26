<?php

namespace App\Repository;

use App\Entity\Report;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\RegisteredUser;

/**
 * @extends ServiceEntityRepository<Report>
 */
class ReportRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Report::class);
    }

    public function findPendingReports(): array
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.transmitter', 't')->addSelect('t')
            ->leftJoin('r.concern', 'c')->addSelect('c')
            ->leftJoin('r.conversation', 'conv')->addSelect('conv')
            ->where('r.status = :status')
            ->setParameter('status', 'pending')
            ->orderBy('r.date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    public function findOneForModeration(int $id): ?Report
    {
        return $this->createQueryBuilder('r')
            ->leftJoin('r.transmitter', 't')->addSelect('t')
            ->leftJoin('r.concern', 'c')->addSelect('c')
            ->leftJoin('r.conversation', 'conv')->addSelect('conv')
            ->leftJoin('conv.messages', 'm')->addSelect('m')
            ->where('r.id = :id')
            ->setParameter('id', $id)
            ->orderBy('m.sendingDate', 'ASC')
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findHistoryForConcern(RegisteredUser $user, ?int $excludeId = null): array
    {
        $qb = $this->createQueryBuilder('r')
            ->leftJoin('r.transmitter', 't')->addSelect('t')
            ->where('r.concern = :user')
            ->setParameter('user', $user)
            ->orderBy('r.date', 'DESC');

        if ($excludeId !== null) {
            $qb->andWhere('r.id != :excludeId')
               ->setParameter('excludeId', $excludeId);
        }

        return $qb->getQuery()->getResult();
    }

    //    /**
    //     * @return Report[] Returns an array of Report objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Report
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
