<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Response;
use App\Exception\DomainException;
use App\Service\OrderService;

final class OrderController
{
    public function __construct(private readonly OrderService $orderService) {}

    public function create(): Response
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? [];

        $customerId = $input['customer_id'] ?? null;
        $serviceId  = $input['service_id']  ?? null;
        $lat        = $input['lat']         ?? null;
        $lng        = $input['lng']         ?? null;
        $address    = $input['address']     ?? null;

        if (!$customerId || !$serviceId || $lat === null || $lng === null) {
            return Response::json(['error' => 'customer_id, service_id, lat, lng required'], 422);
        }

        try {
            $order = $this->orderService->createOrder(
                customerId: (string) $customerId,
                serviceId:  (string) $serviceId,
                lat:        (float) $lat,
                lng:        (float) $lng,
                addressText: $address ? (string) $address : null,
            );

            return Response::json([
                'id'       => $order->id,
                'order_no' => $order->orderNo,
                'status'   => $order->status->value,
                'amount'   => $order->amount,
            ], 201);
        } catch (DomainException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }
}