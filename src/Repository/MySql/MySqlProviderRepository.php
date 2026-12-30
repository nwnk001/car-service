<?php
declare(strict_types=1);

namespace App\Repository\MySql;

use App\Repository\Contracts\ProviderRepositoryInterface;

final class MySqlProviderRepository implements ProviderRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo) {}

    public function findAvailableNear(
        float $lat,
        float $lng,
        string $serviceId,
        int $limit = 20
    ): array {
        $sql = "
            SELECT
                p.id, p.user_id, p.business_name,
                p.rating_avg, p.completed_orders,
                p.base_lat, p.base_lng, p.service_radius_km,
                ST_Distance_Sphere(
                    POINT(p.base_lng, p.base_lat),
                    POINT(:lng, :lat)
                ) / 1000 AS distance_km
            FROM provider_profiles p
            INNER JOIN provider_services ps ON ps.provider_id = p.id
            WHERE p.online_status = 1
              AND p.qualification_status = 'approved'
              AND ps.service_id = :service_id
            HAVING distance_km <= p.service_radius_km
            ORDER BY distance_km ASC
            LIMIT :limit
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':lat', $lat);
        $stmt->bindValue(':lng', $lng);
        $stmt->bindValue(':service_id', $serviceId);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function findById(string $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM provider_profiles WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function listAll(int $limit = 200): array
    {
        $sql = '
            SELECT p.id, p.business_name, p.qualification_status,
                   p.online_status, p.rating_avg, p.completed_orders,
                   p.service_radius_km, p.base_lat, p.base_lng,
                   u.name AS contact_name, u.phone, u.email
            FROM provider_profiles p
            JOIN users u ON u.id = p.user_id
            ORDER BY p.created_at DESC
            LIMIT :limit
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function setOnlineStatus(string $providerId, bool $online): void
    {
        $stmt = $this->pdo->prepare('UPDATE provider_profiles SET online_status = ? WHERE id = ?');
        $stmt->execute([$online ? 1 : 0, $providerId]);
    }
}