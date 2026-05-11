<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/business_logic.php';

require_permission('suppliers');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('طلب غير صالح.');
    }
    require_valid_csrf();
    $result = reverse_supplier_payment_transaction($pdo, (int) ($_POST['payment_id'] ?? 0), trim((string) ($_POST['reason'] ?? 'عكس دفعة مورد')), (int) $_SESSION['user_id']);
    log_activity($pdo, 'supplier_payment_reverse', 'Supplier payment reversed: ' . $result['purchase_number'], [
        'module' => 'suppliers',
        'entity_type' => 'supplier_payment',
        'entity_id' => $result['payment_id'] ?? null,
        'reason' => trim((string) ($_POST['reason'] ?? '')),
        'before_data' => null,
        'after_data' => $result,
    ]);
    $_SESSION['success_message'] = 'تم عكس دفعة المورد بنجاح.';
} catch (Throwable $e) {
    $_SESSION['error_message'] = $e->getMessage();
}
$redirect = safe_redirect_target((string) ($_POST['redirect_to'] ?? 'index.php'), 'index.php');
header('Location: ' . $redirect);
exit;
