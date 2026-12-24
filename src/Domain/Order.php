<?php
declare(strict_types=1);

namespace App\Domain;

use App\Exception\DomainException;

final class Order
{
    public function __construct(
        public readonly string $id,
        public readonly string $orderNo,
        public readonly string $customerId,
        public ?string $providerId,
        public readonly string $serviceId,
        public OrderStatus $status,
        public readonly float $amount,
        public readonly float $lat,
        public readonly float $lng,
        public readonly ?string $addressText,
        public readonly \DateTimeImmutable $createdAt,
        public ?\DateTimeImmutable $acceptedAt = null,
        public ?\DateTimeImmutable $completedAt = null,
    ) {}

    public function accept(string $providerId): void
    {
        if ($this->status !== OrderStatus::Pending) {
            throw new DomainException('Order is not pending');
        }
        $this->providerId = $providerId;
        $this->status = OrderStatus::Accepted;
        $this->acceptedAt = new \DateTimeImmutable();
    }

    public function markPaid(): void
    {
        if ($this->status !== OrderStatus::Completed) {
            throw new DomainException('Only completed orders can be paid');
        }
        $this->status = OrderStatus::Paid;
    }
}