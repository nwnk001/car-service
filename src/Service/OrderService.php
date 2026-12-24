<?php
declare(strict_types=1);

namespace App\Service;

use App\Domain\Order;
use App\Domain\OrderStatus;
use App\Exception\DomainException;
use App\Repository\Contracts\OrderRepositoryInterface;

final class OrderService
{
    public function __construct(
        private readonly OrderRepositoryInterface $orderRepo,
        private readonly \PDO $pdo,
    ) {}

    public function createOrder(
        string $customerId,
        string $serviceId,
        float $lat,
        float $lng,
        ?string $addressText = null,
    ): Order {
        // Validate service exists and fetch base price
        $stmt = $this->pdo->prepare('SELECT base_price, active FROM service_catalog WHERE id = ?');
        $stmt->execute([$serviceId]);
        $service = $stmt->fetch();

        if (!$service) {
            throw new DomainException('Service not found');
        }
        if (!(int) $service['active']) {
            throw new DomainException('Service is not active');
        }

        $order = new Order(
            id:          $this->uuid(),
            orderNo:     $this->generateOrderNo(),
            customerId:  $customerId,
            providerId:  null,
            serviceId:   $serviceId,
            status:      OrderStatus::Pending,
            amount:      (float) $service['base_price'],
            lat:         $lat,
            lng:         $lng,
            addressText: $addressText,
            createdAt:   new \DateTimeImmutable(),
        );

        $this->orderRepo->save($order);
        return $order;
    }

    private function uuid(): string
    {
        $data = random_bytes(16);
        $data[6] = chr(ord($data[6]) & 0x0f | 0x40);
        $data[8] = chr(ord($data[8]) & 0x3f | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
    }

    private function generateOrderNo(): string
    {
        return 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}