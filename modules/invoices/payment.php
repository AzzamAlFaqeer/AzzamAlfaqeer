<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/business_logic.php';

require_permission('payments');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('طلب غير صالح.');
    }

    require_valid_csrf();

    $result = record_customer_payment($pdo, [
        'invoice_id' => $_POST['invoice_id'] ?? 0,
        'amount' => $_POST['amount'] ?? 0,
        'payment_method' => $_POST['payment_method'] ?? 'cash',
        'notes' => $_POST['notes'] ?? '',
        'received_by' => $_SESSION['user_id'],
        'tenant_id' => current_tenant_id(),
    ]);

    log_activity($pdo, 'invoice_payment', 'Invoice payment recorded: ' . $result['invoice_number'], [
        'module' => 'invoices',
        'entity_type' => 'customer_payment',
        'entity_id' => $result['payment_id'] ?? null,
        'before_data' => [
            'invoice_id' => (int) ($_POST['invoice_id'] ?? 0),
            'amount' => (float) ($_POST['amount'] ?? 0),
            'payment_method' => (string) ($_POST['payment_method'] ?? 'cash'),
        ],
        'after_data' => $result,
    ]);

    $_SESSION['success_message'] = 'تم تسجيل السداد بنجاح.';
} catch (Throwable $e) {
    $_SESSION['error_message'] = $e->getMessage();
}

$redirect = safe_redirect_target((string) ($_POST['redirect_to'] ?? 'index.php'), 'index.php');
header('Location: ' . $redirect);
exit;
