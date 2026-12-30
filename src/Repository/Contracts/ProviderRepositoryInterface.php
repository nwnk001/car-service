<?php
declare(strict_types=1);

namespace App\Repository\Contracts;

interface ProviderRepositoryInterface
{
    public function findAvailableNear(
        float $lat,
        float $lng,
        string $serviceId,
        int $limit = 20
    ): array;

    public function findById(string $id): ?array;

    public function listAll(int $limit = 200): array;

    public function setOnlineStatus(string $providerId, bool $online): void;
}