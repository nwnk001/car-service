<?php
declare(strict_types=1);

namespace App\Service;

use App\Repository\Contracts\ProviderRepositoryInterface;

final class MatchingService
{
    public function __construct(
        private readonly ProviderRepositoryInterface $providerRepo,
    ) {}

    public function findNearby(float $lat, float $lng, string $serviceId, int $limit = 20): array
    {
        $candidates = $this->providerRepo->findAvailableNear($lat, $lng, $serviceId, $limit);

        $scored = array_map(function (array $p) {
            $radius        = max((float) $p['service_radius_km'], 1.0);
            $distanceScore = 1 - min((float) $p['distance_km'] / $radius, 1);
            $ratingScore   = (float) $p['rating_avg'] / 5;
            $expScore      = min((int) $p['completed_orders'] / 100, 1);

            $p['score'] = round(
                0.45 * $distanceScore +
                0.35 * $ratingScore +
                0.20 * $expScore,
                4
            );
            return $p;
        }, $candidates);

        usort($scored, fn($a, $b) => $b['score'] <=> $a['score']);

        return $scored;
    }
}