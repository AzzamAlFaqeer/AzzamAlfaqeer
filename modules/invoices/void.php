<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/business_logic.php';

require_permission('invoices');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('طلب غير صالح.');
    }

    require_valid_csrf();

    $reason = trim((string) ($_POST['reason'] ?? 'سبب الإلغاء غير محدد'));
    $result = void_invoice_transaction(
        $pdo,
        (int) ($_POST['invoice_id'] ?? 0),
        $reason,
        (int) $_SESSION['user_id'],
        current_tenant_id()
    );

    log_activity($pdo, 'invoice_void', 'Invoice voided: ' . $result['invoice_number'], [
        'module' => 'invoices',
        'entity_type' => 'invoice',
        'entity_id' => $result['invoice_id'] ?? null,
        'reason' => $reason,
        'before_data' => null,
        'after_data' => $result,
    ]);

    $_SESSION['success_message'] = 'تم إلغاء الفاتورة وإنشاء القيد العكسي.';
} catch (Throwable $e) {
    $_SESSION['error_message'] = $e->getMessage();
}

$redirect = safe_redirect_target((string) ($_POST['redirect_to'] ?? 'index.php'), 'index.php');
header('Location: ' . $redirect);
exit;
