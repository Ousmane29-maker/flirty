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
        $this->filterByDistanceOnly($qb, $user);
        $this->applyPreferences($qb, $user);

        $qb->andWhere('ru.id != :me')->setParameter('me', $user->getId());
        $qb->andWhere('ru.visible = true');

        $results = $qb->getQuery()->getResult();

        // Tri par affinité (Logique métier)
        usort($results, function($a, $b) use ($user) {
            $scoreA = $this->calculateMatchScore($user, $a);
            $scoreB = $this->calculateMatchScore($user, $b);
            return $scoreB <=> $scoreA;
        });

        // Formatage des résultats
        $finalResults = [];
        foreach ($results as $profile) {
            $finalResults[] = [
                'profile' => $profile,
                'distance' => $this->getDistance(
                    $user->getLatitude(), $user->getLongitude(),
                    $profile->getLatitude(), $profile->getLongitude()
                )
            ];
        }

        return array_slice($finalResults, 0, $limit);
    }

    /**
     * Filtre uniquement sur la zone géographique définie dans les préférences
     */
    private function filterByDistanceOnly(QueryBuilder $qb, RegisteredUser $user): void
    {
        $pref = $user->getPreference();
        $maxDist = $pref ? $pref->getDistanceMax() : 50; // 50km par défaut si pas de pref
        $lat = $user->getLatitude();
        $lon = $user->getLongitude();

        if (!$lat || !$lon) {
            return;
        }

        if ($lat && $lon) {
            $latDelta = $maxDist / 111;
            $lonDelta = $maxDist / (111 * cos(deg2rad($lat)));

            $qb->andWhere('ru.latitude BETWEEN :latMin AND :latMax')
                ->andWhere('ru.longitude BETWEEN :lonMin AND :lonMax')
                ->setParameter('latMin', $lat - $latDelta)
                ->setParameter('latMax', $lat + $latDelta)
                ->setParameter('lonMin', $lon - $lonDelta)
                ->setParameter('lonMax', $lon + $lonDelta);
        }
    }

    /**
     * Score : Points pour les intérêts communs - Distance
     */
    private function calculateMatchScore(RegisteredUser $me, RegisteredUser $other): float
    {
        $score = 0;

        // +20 points par intérêt en commun
        foreach ($me->getCenterOfInterests() as $myInterest) {
            if ($other->getCenterOfInterests()->contains($myInterest)) {
                $score += 20;
            }
        }

        // Calcul de la distance réelle pour affiner le tri
        if ($me->getLatitude() && $other->getLatitude()) {
            $distance = $this->getDistance(
                $me->getLatitude(), $me->getLongitude(),
                $other->getLatitude(), $other->getLongitude()
            );

            // On retire 1 point par km (donc plus c'est proche, plus le score reste haut)
            $score -= $distance;
        }

        return $score;
    }

    /**
     * Haversine (Distance KM)
     */
    private function getDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $earthRadius = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat/2) * sin($dLat/2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon/2) * sin($dLon/2);
        $c = 2 * atan2(sqrt($a), sqrt(1-$a));
        return $earthRadius * $c;
    }

    /**
     * Exclure les interactions existantes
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

        $qb->andWhere($qb->expr()->notIn('ru.id', $subQuery))
            ->setParameter('me', $user->getId());
    }

    private function applyPreferences(QueryBuilder $qb, RegisteredUser $user): void
    {
        $pref = $user->getPreference();
        if (!$pref) {
            return;
        }

        //  Filtrage par Genre
        if ($pref->getGenderType()) {
            $qb->andWhere('ru.gender = :targetGender')
                ->setParameter('targetGender', $pref->getGenderType());
        }

        // Filtrage par Âge
        $now = new \DateTimeImmutable();

        if ($pref->getAgeMin()) {
            $maxBirthDate = $now->modify("-" . $pref->getAgeMin() . " years");
            $qb->andWhere('ru.birth_date <= :maxBirthDate')
                ->setParameter('maxBirthDate', $maxBirthDate);
        }

        if ($pref->getAgeMax()) {
            $minBirthDate = $now->modify("-" . ($pref->getAgeMax() + 1) . " years + 1 day");
            $qb->andWhere('ru.birth_date >= :minBirthDate')
                ->setParameter('minBirthDate', $minBirthDate);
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
