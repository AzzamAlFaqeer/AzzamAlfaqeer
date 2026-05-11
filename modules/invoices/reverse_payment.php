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

    $reason = trim((string) ($_POST['reason'] ?? 'سبب العكس غير محدد'));
    $result = reverse_customer_payment_transaction(
        $pdo,
        (int) ($_POST['payment_id'] ?? 0),
        $reason,
        (int) $_SESSION['user_id'],
        current_tenant_id()
    );

    log_activity($pdo, 'customer_payment_reverse', 'Invoice payment reversed: ' . $result['invoice_number'], [
        'module' => 'invoices',
        'entity_type' => 'customer_payment',
        'entity_id' => $result['payment_id'] ?? null,
        'reason' => $reason,
        'before_data' => null,
        'after_data' => $result,
    ]);

    $_SESSION['success_message'] = 'تم عكس دفعة العميل بنجاح.';
} catch (Throwable $e) {
    $_SESSION['error_message'] = $e->getMessage();
}

$redirect = safe_redirect_target((string) ($_POST['redirect_to'] ?? 'index.php'), 'index.php');
header('Location: ' . $redirect);
exit;
