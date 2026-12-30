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
        $raw = file_get_contents('php://input');
        $input = is_string($raw) ? (json_decode($raw, true) ?? []) : [];

        $customerId = $input['customer_id'] ?? null;
        $serviceId = $input['service_id'] ?? null;
        $lat = $input['lat'] ?? null;
        $lng = $input['lng'] ?? null;
        $address = $input['address'] ?? null;

        if (!$customerId || !$serviceId || $lat === null || $lng === null) {
            return Response::json([
                'error' => 'customer_id, service_id, lat, lng required',
            ], 422);
        }

        try {
            $order = $this->orderService->createOrder(
                customerId: (string) $customerId,
                serviceId: (string) $serviceId,
                lat: (float) $lat,
                lng: (float) $lng,
                addressText: $address ? (string) $address : null,
            );

            return Response::json([
                'id' => $order->id,
                'order_no' => $order->orderNo,
                'status' => $order->status->value,
                'amount' => $order->amount,
            ], 201);
        } catch (DomainException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }

    public function show(string $id): Response
    {
        try {
            $result = $this->orderService->getOrderWithLog($id);
            $order = $result['order'];

            return Response::json([
                'id' => $order->id,
                'order_no' => $order->orderNo,
                'status' => $order->status->value,
                'amount' => $order->amount,
                'provider_id' => $order->providerId,
                'address' => $order->addressText,
                'status_log' => $result['status_log'],
            ]);
        } catch (DomainException $e) {
            return Response::json(['error' => $e->getMessage()], 404);
        }
    }

    public function accept(string $id): Response
    {
        $raw = file_get_contents('php://input');
        $input = is_string($raw) ? (json_decode($raw, true) ?? []) : [];
        $providerId = $input['provider_id'] ?? null;

        if (!$providerId) {
            return Response::json(['error' => 'provider_id required'], 422);
        }

        try {
            $order = $this->orderService->acceptOrder($id, (string) $providerId);

            return Response::json([
                'id' => $order->id,
                'order_no' => $order->orderNo,
                'status' => $order->status->value,
                'provider_id' => $order->providerId,
            ]);
        } catch (DomainException $e) {
            return Response::json(['error' => $e->getMessage()], 422);
        }
    }
    public function index(): Response
{
    $status = $_GET['status'] ?? null;
    $orders = $this->orderService->listOrders($status ? (string) $status : null);
    return Response::json(['count' => count($orders), 'orders' => $orders]);
}
    
}
