<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';

require_permission('payments');

header('Content-Type: application/json; charset=utf-8');

try {
    $id = (int) ($_GET['id'] ?? 0);
    $tenantId = current_tenant_id();
    $sql = "SELECT remaining_credit FROM invoices WHERE id = ?";
    $params = [$id];
    if (tenant_column_exists($pdo, 'invoices', 'tenant_id')) {
        $sql .= " AND tenant_id = ?";
        $params[] = $tenantId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $remaining = $stmt->fetchColumn();

    echo json_encode([
        'success' => true,
        'remaining' => number_format((float) $remaining, 2, '.', ''),
    ]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
    ]);
}
