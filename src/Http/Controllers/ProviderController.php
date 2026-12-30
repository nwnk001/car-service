<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Response;
use App\Repository\Contracts\ProviderRepositoryInterface;
use App\Service\MatchingService;

final class ProviderController
{
    public function __construct(
        private readonly MatchingService $matchingService,
        private readonly ProviderRepositoryInterface $providerRepo,
    ) {}

    public function index(): Response
    {
        $providers = $this->providerRepo->listAll();
        return Response::json(['providers' => $providers]);
    }

    public function nearby(): Response
    {
        $lat       = $_GET['lat']        ?? null;
        $lng       = $_GET['lng']        ?? null;
        $serviceId = $_GET['service_id'] ?? null;

        if ($lat === null || $lng === null || !$serviceId) {
            return Response::json(['error' => 'lat, lng, service_id required'], 422);
        }

        $providers = $this->matchingService->findNearby(
            (float) $lat,
            (float) $lng,
            (string) $serviceId,
        );

        return Response::json([
            'count'     => count($providers),
            'providers' => array_map(fn($p) => [
                'id'               => $p['id'],
                'business_name'    => $p['business_name'],
                'distance_km'      => round((float) $p['distance_km'], 2),
                'rating_avg'       => (float) $p['rating_avg'],
                'completed_orders' => (int) $p['completed_orders'],
                'score'            => $p['score'],
                'base_lat'         => (float) $p['base_lat'],
                'base_lng'         => (float) $p['base_lng'],
            ], $providers),
        ]);
    }
}