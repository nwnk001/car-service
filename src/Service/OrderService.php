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
    public function acceptOrder(string $orderId, string $providerId): Order
{
    $order = $this->orderRepo->findById($orderId);
    if (!$order) {
        throw new DomainException('Order not found');
    }

    // Verify provider exists and is approved + online
    $stmt = $this->pdo->prepare("
        SELECT qualification_status, online_status
        FROM provider_profiles WHERE id = ?
    ");
    $stmt->execute([$providerId]);
    $provider = $stmt->fetch();

    if (!$provider) {
        throw new DomainException('Provider not found');
    }
    if ($provider['qualification_status'] !== 'approved') {
        throw new DomainException('Provider not approved');
    }
    if (!(int) $provider['online_status']) {
        throw new DomainException('Provider is offline');
    }

    $order->accept($providerId);
    $this->orderRepo->save($order);
    $this->orderRepo->updateStatus(
        $order->id,
        OrderStatus::Pending,
        OrderStatus::Accepted,
        $providerId,
        'Provider accepted order'
    );

    return $order;
}

public function getOrderWithLog(string $orderId): array
{
    $order = $this->orderRepo->findById($orderId);
    if (!$order) {
        throw new DomainException('Order not found');
    }
    return [
        'order' => $order,
        'status_log' => $this->orderRepo->findStatusLog($orderId),
    ];
}

public function listOrders(?string $status = null): array
{
    $sql = 'SELECT id, order_no, customer_id, provider_id, service_id, status, amount, address_text, created_at
            FROM orders';
    $params = [];
    if ($status) {
        $sql .= ' WHERE status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY created_at DESC LIMIT 100';

    $stmt = $this->pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

}