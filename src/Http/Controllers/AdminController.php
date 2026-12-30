<?php
declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Response;

final class AdminController
{
    public function __construct(private readonly \PDO $pdo) {}

    public function ledger(): Response
    {
        $status = $_GET['status'] ?? null;
        $sql = '
            SELECT l.id, l.order_id, l.provider_id, l.commission_rate,
                   l.commission_amount, l.settlement_status, l.created_at,
                   o.order_no, o.amount AS order_amount,
                   p.business_name
            FROM commission_ledger l
            JOIN orders o ON o.id = l.order_id
            JOIN provider_profiles p ON p.id = l.provider_id
        ';
        $params = [];
        if ($status) {
            $sql .= ' WHERE l.settlement_status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY l.created_at DESC LIMIT 200';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return Response::json(['ledger' => $stmt->fetchAll()]);
    }
}