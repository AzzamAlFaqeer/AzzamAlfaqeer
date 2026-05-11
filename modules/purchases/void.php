<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/business_logic.php';

require_permission('purchases');

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new RuntimeException('طريقة الطلب غير صحيحة.');
    }

    require_valid_csrf();

    $result = void_purchase_transaction(
        $pdo,
        (int) ($_POST['purchase_id'] ?? 0),
        trim((string) ($_POST['reason'] ?? 'إلغاء فاتورة الشراء')),
        (int) $_SESSION['user_id']
    );

    log_activity($pdo, 'purchase_void', 'Purchase voided: ' . $result['purchase_number'], [
        'module' => 'purchases',
        'entity_type' => 'purchase',
        'entity_id' => $result['purchase_id'] ?? null,
        'reason' => trim((string) ($_POST['reason'] ?? '')),
        'before_data' => null,
        'after_data' => $result,
    ]);

    $_SESSION['success_message'] = 'تم إلغاء فاتورة الشراء بنجاح.';
} catch (Throwable $e) {
    $_SESSION['error_message'] = $e->getMessage();
}

$redirect = safe_redirect_target((string) ($_POST['redirect_to'] ?? 'list.php'), 'list.php');
header('Location: ' . $redirect);
exit;