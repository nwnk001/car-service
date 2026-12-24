<?php
declare(strict_types=1);

namespace App\Repository\MySql;

use App\Domain\Order;
use App\Domain\OrderStatus;
use App\Repository\Contracts\OrderRepositoryInterface;

final class MySqlOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private readonly \PDO $pdo) {}

    public function findById(string $id): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findByOrderNo(string $orderNo): ?Order
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE order_no = ?');
        $stmt->execute([$orderNo]);
        $row = $stmt->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function save(Order $order): void
    {
        $stmt = $this->pdo->prepare("
            INSERT INTO orders (id, order_no, customer_id, provider_id, service_id,
                                status, amount, location_lat, location_lng, address_text,
                                created_at, accepted_at, completed_at)
            VALUES (:id, :order_no, :customer_id, :provider_id, :service_id,
                    :status, :amount, :lat, :lng, :address,
                    :created_at, :accepted_at, :completed_at)
            ON DUPLICATE KEY UPDATE
                provider_id = VALUES(provider_id),
                status = VALUES(status),
                accepted_at = VALUES(accepted_at),
                completed_at = VALUES(completed_at)
        ");
        $stmt->execute([
            ':id'          => $order->id,
            ':order_no'    => $order->orderNo,
            ':customer_id' => $order->customerId,
            ':provider_id' => $order->providerId,
            ':service_id'  => $order->serviceId,
            ':status'      => $order->status->value,
            ':amount'      => $order->amount,
            ':lat'         => $order->lat,
            ':lng'         => $order->lng,
            ':address'     => $order->addressText,
            ':created_at'  => $order->createdAt->format('Y-m-d H:i:s'),
            ':accepted_at' => $order->acceptedAt?->format('Y-m-d H:i:s'),
            ':completed_at'=> $order->completedAt?->format('Y-m-d H:i:s'),
        ]);
    }

    private function hydrate(array $row): Order
    {
        return new Order(
            id:           $row['id'],
            orderNo:      $row['order_no'],
            customerId:   $row['customer_id'],
            providerId:   $row['provider_id'],
            serviceId:    $row['service_id'],
            status:       OrderStatus::from($row['status']),
            amount:       (float) $row['amount'],
            lat:          (float) $row['location_lat'],
            lng:          (float) $row['location_lng'],
            addressText:  $row['address_text'],
            createdAt:    new \DateTimeImmutable($row['created_at']),
            acceptedAt:   $row['accepted_at']  ? new \DateTimeImmutable($row['accepted_at'])  : null,
            completedAt:  $row['completed_at'] ? new \DateTimeImmutable($row['completed_at']) : null,
        );
    }
}