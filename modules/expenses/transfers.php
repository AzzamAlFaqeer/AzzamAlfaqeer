<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';

require_permission('expenses');

function ar_transfer(string $text): string
{
    return json_decode('"' . $text . '"', true) ?: $text;
}

$page_title = ar_transfer('\u062a\u0648\u0631\u064a\u062f \u0627\u0644\u0643\u0627\u0634 \u0644\u0644\u0634\u0628\u0643\u0629');
$success_message = '';
$error_message = '';
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'add_transfer') {
        try {
            $result = record_cash_to_network_transfer($pdo, [
                'transfer_date' => $_POST['transfer_date'] ?? date('Y-m-d'),
                'amount' => (float) ($_POST['amount'] ?? 0),
                'received_by_name' => clean_input($_POST['received_by_name'] ?? ''),
                'notes' => clean_input($_POST['notes'] ?? ''),
                'created_by' => (int) $_SESSION['user_id'],
                'tenant_id' => $tenantId,
            ]);

            $success_message = ar_transfer('\u062a\u0645 \u062a\u0633\u062c\u064a\u0644 \u062d\u0631\u0643\u0629 \u0627\u0644\u062a\u0648\u0631\u064a\u062f \u0628\u0646\u062c\u0627\u062d \u0648\u0631\u0628\u0637\u0647\u0627 \u0645\u062d\u0627\u0633\u0628\u064a\u0627\u064b.');
            log_activity($pdo, 'cash_network_transfer_add', 'Cash/network transfer added: ' . $result['transfer_number'] . ' - ' . $result['amount'] . ' SAR', [
                'module' => 'expenses',
                'entity_type' => 'cash_network_transfer',
                'entity_id' => $result['transfer_id'],
                'before_data' => null,
                'after_data' => $result,
            ]);
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }
    }

    if ($action === 'reverse_transfer') {
        try {
            $result = reverse_cash_to_network_transfer(
                $pdo,
                (int) ($_POST['transfer_id'] ?? 0),
                trim((string) ($_POST['reason'] ?? ar_transfer('\u0639\u0643\u0633 \u062d\u0631\u0643\u0629 \u062a\u0648\u0631\u064a\u062f'))),
                (int) $_SESSION['user_id']
            );

            $success_message = ar_transfer('\u062a\u0645 \u0639\u0643\u0633 \u062d\u0631\u0643\u0629 \u0627\u0644\u062a\u0648\u0631\u064a\u062f \u0645\u062d\u0627\u0633\u0628\u064a\u0627\u064b \u0628\u0646\u062c\u0627\u062d.');
            log_activity($pdo, 'cash_network_transfer_reverse', 'Cash/network transfer reversed: ' . $result['transfer_number'], [
                'module' => 'expenses',
                'entity_type' => 'cash_network_transfer',
                'entity_id' => $result['transfer_id'],
                'reason' => trim((string) ($_POST['reason'] ?? '')),
                'before_data' => null,
                'after_data' => $result,
            ]);
        } catch (Throwable $e) {
            $error_message = $e->getMessage();
        }
    }
}

$search = trim((string) ($_GET['search'] ?? ''));
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$transfers = [];
$totals = ['total_amount' => 0];
$totalRecords = 0;

try {
    if (!table_exists($pdo, 'cash_network_transfers')) {
        throw new RuntimeException(ar_transfer('\u0635\u0641\u062d\u0629 \u0627\u0644\u062a\u0648\u0631\u064a\u062f \u062a\u062d\u062a\u0627\u062c \u0645\u062e\u0637\u0637 \u0642\u0627\u0639\u062f\u0629 \u0628\u064a\u0627\u0646\u0627\u062a \u0645\u0643\u062a\u0645\u0644\u0627\u064b. \u0631\u0627\u062c\u0639 config/database.sql \u0648\u062a\u0623\u0643\u062f \u0623\u0646 \u0627\u0644\u0642\u0627\u0639\u062f\u0629 \u0645\u0647\u064a\u0623\u0629 \u0628\u0627\u0644\u0628\u0646\u064a\u0629 \u0627\u0644\u062d\u062f\u064a\u062b\u0629.'));
    }

    $hasVoidColumns = column_exists($pdo, 'cash_network_transfers', 'is_void');

    $filterClauses = ['1=1'];
    $params = [];
    if (table_has_tenant($pdo, 'cash_network_transfers')) {
        $filterClauses[] = 't.tenant_id = ?';
        $params[] = $tenantId;
    }

    if ($search !== '') {
        $searchLike = '%' . $search . '%';
        $filterClauses[] = '(t.transfer_number LIKE ? OR t.received_by_name LIKE ? OR t.notes LIKE ?)';
        $params[] = $searchLike;
        $params[] = $searchLike;
        $params[] = $searchLike;
    }

    if ($dateFrom !== '') {
        $filterClauses[] = 't.transfer_date >= ?';
        $params[] = $dateFrom;
    }

    if ($dateTo !== '') {
        $filterClauses[] = 't.transfer_date <= ?';
        $params[] = $dateTo;
    }

    $filterSql = implode(' AND ', $filterClauses);

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM cash_network_transfers t WHERE {$filterSql}");
    $countStmt->execute($params);
    $totalRecords = (int) $countStmt->fetchColumn();

    $listStmt = $pdo->prepare("
        SELECT t.*, creator.full_name AS created_by_name, voider.full_name AS voided_by_name
        FROM cash_network_transfers t
        LEFT JOIN users creator ON creator.id = t.created_by
        LEFT JOIN users voider ON voider.id = t.voided_by
        WHERE {$filterSql}
        ORDER BY t.transfer_date DESC, t.id DESC
        LIMIT {$perPage} OFFSET {$offset}
    ");
    $listStmt->execute($params);
    $transfers = $listStmt->fetchAll();

    $totalsFilterSql = $filterSql . ($hasVoidColumns ? ' AND COALESCE(t.is_void,0)=0' : '');
    $totalsStmt = $pdo->prepare("
        SELECT COALESCE(SUM(t.amount), 0) AS total_amount
        FROM cash_network_transfers t
        WHERE {$totalsFilterSql}
    ");
    $totalsStmt->execute($params);
    $totals = $totalsStmt->fetch() ?: $totals;
} catch (Throwable $e) {
    $error_message = $e->getMessage();
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label"><?php echo ar_transfer('\u0628\u062d\u062b'); ?></label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo ar_transfer('\u0631\u0642\u0645 \u0627\u0644\u062d\u0631\u0643\u0629 \u0623\u0648 \u0627\u0644\u0634\u062e\u0635 \u0627\u0644\u0645\u0633\u062a\u0644\u0645'); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><?php echo ar_transfer('\u0645\u0646 \u062a\u0627\u0631\u064a\u062e'); ?></label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label"><?php echo ar_transfer('\u0625\u0644\u0649 \u062a\u0627\u0631\u064a\u062e'); ?></label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-primary w-100"><?php echo ar_transfer('\u062a\u0635\u0641\u064a\u0629'); ?></button>
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary w-100" data-bs-toggle="modal" data-bs-target="#transferModal">
                        <i class="fas fa-plus"></i>
                        <span><?php echo ar_transfer('\u0625\u0636\u0627\u0641\u0629 \u062a\u0648\u0631\u064a\u062f \u062c\u062f\u064a\u062f'); ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-muted mb-2"><?php echo ar_transfer('\u0625\u062c\u0645\u0627\u0644\u064a \u0645\u0627 \u062a\u0645 \u062a\u0648\u0631\u064a\u062f\u0647 \u0625\u0644\u0649 \u062d\u0633\u0627\u0628 \u0627\u0644\u0634\u0628\u0643\u0629'); ?></div>
                    <div class="h3 mb-0 text-primary"><?php echo number_format((float) $totals['total_amount'], 2); ?> ر.س</div>
                </div>
            </div>
        </div>
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body text-center">
                    <div class="text-muted mb-2"><?php echo ar_transfer('\u0639\u062f\u062f \u062d\u0631\u0643\u0627\u062a \u0627\u0644\u062a\u0648\u0631\u064a\u062f'); ?></div>
                    <div class="h3 mb-0 text-success"><?php echo number_format($totalRecords); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><?php echo ar_transfer('\u0633\u062c\u0644 \u062a\u0648\u0631\u064a\u062f \u0627\u0644\u0643\u0627\u0634 \u0644\u0644\u0634\u0628\u0643\u0629'); ?></span>
            <span class="text-muted small"><?php echo $totalRecords; ?> <?php echo ar_transfer('\u062d\u0631\u0643\u0629'); ?></span>
        </div>
        <div class="card-body">
            <?php if ($transfers): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th><?php echo ar_transfer('\u0631\u0642\u0645 \u0627\u0644\u062d\u0631\u0643\u0629'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u062a\u0627\u0631\u064a\u062e'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u0645\u0628\u0644\u063a'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u0634\u062e\u0635 \u0627\u0644\u0645\u0633\u062a\u0644\u0645'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u0628\u064a\u0627\u0646'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u062d\u0627\u0644\u0629'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u0625\u062f\u062e\u0627\u0644'); ?></th>
                                <th><?php echo ar_transfer('\u0627\u0644\u0625\u062c\u0631\u0627\u0621'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $counter = $offset + 1; ?>
                            <?php foreach ($transfers as $transfer): ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td class="fw-semibold"><?php echo htmlspecialchars($transfer['transfer_number']); ?></td>
                                    <td><?php echo htmlspecialchars($transfer['transfer_date']); ?></td>
                                    <td class="text-primary fw-bold"><?php echo number_format((float) $transfer['amount'], 2); ?> ر.س</td>
                                    <td><?php echo htmlspecialchars($transfer['received_by_name']); ?></td>
                                    <td><?php echo htmlspecialchars($transfer['notes'] ?: '-'); ?></td>
                                    <td>
                                        <?php if ((int) ($transfer['is_void'] ?? 0) === 1): ?>
                                            <span class="badge bg-danger"><?php echo ar_transfer('\u0645\u0639\u0643\u0648\u0633\u0629'); ?></span>
                                            <div class="small text-muted mt-1"><?php echo htmlspecialchars($transfer['voided_by_name'] ?: '-'); ?></div>
                                            <div class="small text-muted"><?php echo htmlspecialchars($transfer['voided_at'] ?: '-'); ?></div>
                                        <?php else: ?>
                                            <span class="badge bg-success"><?php echo ar_transfer('\u0646\u0634\u0637\u0629'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($transfer['created_by_name'] ?: '-'); ?></td>
                                    <td class="text-nowrap">
                                        <a href="transfer_print.php?id=<?php echo (int) $transfer['id']; ?>" target="_blank" class="btn btn-sm btn-outline-secondary">
                                            <?php echo ar_transfer('\u0637\u0628\u0627\u0639\u0629'); ?>
                                        </a>
                                        <?php if ((int) ($transfer['is_void'] ?? 0) === 0): ?>
                                            <button
                                                type="button"
                                                class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal"
                                                data-bs-target="#reverseTransferModal"
                                                data-transfer-id="<?php echo (int) $transfer['id']; ?>"
                                                data-transfer-number="<?php echo htmlspecialchars($transfer['transfer_number']); ?>"
                                            >
                                                <?php echo ar_transfer('\u0639\u0643\u0633'); ?>
                                            </button>
                                        <?php else: ?>
                                            <span class="text-muted small"><?php echo ar_transfer('\u062a\u0645 \u0627\u0644\u0639\u0643\u0633'); ?></span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php echo paginate($totalRecords, $perPage, $page, 'transfers.php?search=' . urlencode($search) . '&date_from=' . urlencode($dateFrom) . '&date_to=' . urlencode($dateTo)); ?>
            <?php else: ?>
                <div class="text-center text-muted py-5"><?php echo ar_transfer('\u0644\u0627 \u062a\u0648\u062c\u062f \u062d\u0631\u0643\u0627\u062a \u062a\u0648\u0631\u064a\u062f \u0636\u0645\u0646 \u0647\u0630\u0627 \u0627\u0644\u0646\u0637\u0627\u0642.'); ?></div>
            <?php endif; ?>
        </div>
    </div>
</div>

<div class="modal fade" id="transferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="add_transfer">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo ar_transfer('\u062a\u0633\u062c\u064a\u0644 \u062a\u0648\u0631\u064a\u062f \u0643\u0627\u0634 \u0625\u0644\u0649 \u0627\u0644\u0634\u0628\u0643\u0629'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label"><?php echo ar_transfer('\u0627\u0644\u062a\u0627\u0631\u064a\u062e'); ?></label>
                        <input type="date" class="form-control" name="transfer_date" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo ar_transfer('\u0627\u0644\u0645\u0628\u0644\u063a'); ?></label>
                        <input type="number" class="form-control" name="amount" step="0.01" min="0.01" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label"><?php echo ar_transfer('\u0627\u0644\u0634\u062e\u0635 \u0627\u0644\u0645\u0633\u062a\u0644\u0645'); ?></label>
                        <input type="text" class="form-control" name="received_by_name" required>
                    </div>
                    <div class="mb-0">
                        <label class="form-label"><?php echo ar_transfer('\u0627\u0644\u0628\u064a\u0627\u0646'); ?></label>
                        <textarea class="form-control" name="notes" rows="3" placeholder="<?php echo ar_transfer('\u0627\u062e\u062a\u064a\u0627\u0631\u064a'); ?>"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo ar_transfer('\u0625\u0644\u063a\u0627\u0621'); ?></button>
                    <button type="submit" class="btn btn-primary"><?php echo ar_transfer('\u062d\u0641\u0638 \u0627\u0644\u062d\u0631\u0643\u0629'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="reverseTransferModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <?php echo csrf_input(); ?>
                <input type="hidden" name="action" value="reverse_transfer">
                <input type="hidden" name="transfer_id" id="reverse_transfer_id">
                <div class="modal-header">
                    <h5 class="modal-title"><?php echo ar_transfer('\u0639\u0643\u0633 \u062d\u0631\u0643\u0629 \u0627\u0644\u062a\u0648\u0631\u064a\u062f'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-3">
                        <?php echo ar_transfer('\u0633\u064a\u062a\u0645 \u0639\u0643\u0633 \u0627\u0644\u062d\u0631\u0643\u0629:'); ?>
                        <strong id="reverse_transfer_number">-</strong>
                    </p>
                    <div class="mb-0">
                        <label class="form-label"><?php echo ar_transfer('\u0633\u0628\u0628 \u0627\u0644\u0639\u0643\u0633'); ?></label>
                        <textarea class="form-control" name="reason" rows="3" required><?php echo ar_transfer('\u0639\u0643\u0633 \u062d\u0631\u0643\u0629 \u062a\u0648\u0631\u064a\u062f'); ?></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"><?php echo ar_transfer('\u0625\u0644\u063a\u0627\u0621'); ?></button>
                    <button type="submit" class="btn btn-danger"><?php echo ar_transfer('\u062a\u0623\u0643\u064a\u062f \u0627\u0644\u0639\u0643\u0633'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var reverseModal = document.getElementById('reverseTransferModal');
    if (!reverseModal) {
        return;
    }

    reverseModal.addEventListener('show.bs.modal', function (event) {
        var button = event.relatedTarget;
        if (!button) {
            return;
        }

        document.getElementById('reverse_transfer_id').value = button.getAttribute('data-transfer-id') || '';
        document.getElementById('reverse_transfer_number').textContent = button.getAttribute('data-transfer-number') || '-';
    });
});
</script>

<?php include '../../includes/footer.php'; ?>
