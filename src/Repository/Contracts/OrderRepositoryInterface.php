<?php
declare(strict_types=1);

namespace App\Repository\Contracts;

use App\Domain\Order;
use App\Domain\OrderStatus;

interface OrderRepositoryInterface
{
    public function findById(string $id): ?Order;
    public function findByOrderNo(string $orderNo): ?Order;
    public function save(Order $order): void;
    public function updateStatus(string $id, OrderStatus $from, OrderStatus $to, ?string $operatorId, ?string $note = null): void;
    public function findStatusLog(string $orderId): array;
}