<?php

namespace App\Repository;

use App\Entity\Interaction;
use App\Entity\RegisteredUser;
use App\Entity\User;
use App\Enum\Gender;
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
    public function findRecommendations(RegisteredUser $user, int $limit = 20, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('ru');

        $this->excludeInteracted($qb, $user);
        $this->filterByDistance($qb, $user, $filters);
        $this->applyPreferences($qb, $user, $filters);

        $qb->andWhere('ru.id != :me')->setParameter('me', $user->getId());
        $qb->andWhere('ru.visible = true');

        $results = $qb->getQuery()->getResult();

        usort($results, function($a, $b) use ($user) {
            $scoreA = $this->calculateMatchScore($user, $a);
            $scoreB = $this->calculateMatchScore($user, $b);
            return $scoreB <=> $scoreA;
        });

        $finalResults = [];
        foreach ($results as $profile) {
            $finalResults[] = [
                'profile'  => $profile,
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
    private function filterByDistance(QueryBuilder $qb, RegisteredUser $user, array $filters = []): void
    {
        $pref    = $user->getPreference();
        $maxDist = $filters['distanceMax'] ?? ($pref ? $pref->getDistanceMax() : 50);
        $lat     = $user->getLatitude();
        $lon     = $user->getLongitude();

        if (!$lat || !$lon) return;

        $latDelta = $maxDist / 111;
        $lonDelta = $maxDist / (111 * cos(deg2rad($lat)));

        $qb->andWhere('ru.latitude BETWEEN :latMin AND :latMax')
            ->andWhere('ru.longitude BETWEEN :lonMin AND :lonMax')
            ->setParameter('latMin', $lat - $latDelta)
            ->setParameter('latMax', $lat + $latDelta)
            ->setParameter('lonMin', $lon - $lonDelta)
            ->setParameter('lonMax', $lon + $lonDelta);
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
    public function getDistance($lat1, $lon1, $lat2, $lon2): float
    {
        $l1 = (float)$lat1; $ln1 = (float)$lon1;
        $l2 = (float)$lat2; $ln2 = (float)$lon2;

        if ($l1 === 0.0 || $l2 === 0.0) return 0.0;

        $earthRadius = 6371;
        $dLat = deg2rad($l2 - $l1);
        $dLon = deg2rad($ln2 - $ln1);

        $a = sin($dLat/2) * sin($dLat/2) +
            cos(deg2rad($l1)) * cos(deg2rad($l2)) * sin($dLon/2) * sin($dLon/2);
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

    private function applyPreferences(QueryBuilder $qb, RegisteredUser $user, array $filters = []): void
    {
        $pref = $user->getPreference();

        // Genre — filtre temporaire prioritaire sur la préférence en base
        $genderType = $filters['genderType'] ?? $pref?->getGenderType()?->value;
        if ($genderType) {
            $qb->andWhere('ru.gender = :targetGender')
                ->setParameter('targetGender', Gender::from($genderType));
        }

        // Âge
        $now    = new \DateTimeImmutable();
        $ageMin = $filters['ageMin'] ?? $pref?->getAgeMin();
        $ageMax = $filters['ageMax'] ?? $pref?->getAgeMax();

        if ($ageMin) {
            $maxBirthDate = $now->modify("-{$ageMin} years");
            $qb->andWhere('ru.birth_date <= :maxBirthDate')
                ->setParameter('maxBirthDate', $maxBirthDate);
        }

        if ($ageMax) {
            $minBirthDate = $now->modify("-" . ($ageMax + 1) . " years + 1 day");
            $qb->andWhere('ru.birth_date >= :minBirthDate')
                ->setParameter('minBirthDate', $minBirthDate);
        }
    }


}
