<?php
declare(strict_types=1);

namespace App\Repository\Contracts;

use App\Domain\Order;

interface OrderRepositoryInterface
{
    public function findById(string $id): ?Order;
    public function findByOrderNo(string $orderNo): ?Order;
    public function save(Order $order): void;
}