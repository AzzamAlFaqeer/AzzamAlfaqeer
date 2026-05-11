<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/business_logic.php';
require_once '../../includes/report_print.php';

require_permission('inventory_issues');

function ar_text(string $value): string
{
    return json_decode('"' . $value . '"') ?? $value;
}

$page_title = ar_text('\u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a');
$success_message = '';
$error_message = '';
$isPrintMode = is_report_print_mode();
$tenantId = current_tenant_id();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_issue') {
    require_valid_csrf();
    try {
        $items = json_decode($_POST['items_json'] ?? '[]', true, 512, JSON_THROW_ON_ERROR);
        $result = record_inventory_issue($pdo, [
            'issue_date' => $_POST['issue_date'] ?? date('Y-m-d'),
            'notes' => $_POST['notes'] ?? '',
            'items' => $items,
            'created_by' => $_SESSION['user_id'],
            'tenant_id' => $tenantId,
        ]);
        log_activity($pdo, 'inventory_issue_add', 'Inventory issue created: ' . $result['issue_number'], [
            'module' => 'inventory',
            'entity_type' => 'inventory_issue',
            'entity_id' => $result['issue_id'],
            'before_data' => null,
            'after_data' => $result,
        ]);
        $success_message = ar_text('\u062a\u0645 \u062d\u0641\u0638 \u0623\u0645\u0631 \u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a: ') . $result['issue_number'];
    } catch (Throwable $e) {
        $error_message = $e->getMessage();
    }
}

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$productId = (int) ($_GET['product_id'] ?? 0);

try {
    $productsSql = "SELECT id, name, unit, current_stock, consumption_stock, avg_cost, min_stock FROM products WHERE is_active = 1";
    $productsParams = [];
    if (table_has_tenant($pdo, 'products')) { $productsSql .= " AND tenant_id = ?"; $productsParams[] = $tenantId; }
    $productsSql .= " ORDER BY name";
    $productsStmt = $pdo->prepare($productsSql);
    $productsStmt->execute($productsParams);
    $products = $productsStmt->fetchAll();
    $statsSql = "SELECT COALESCE(SUM(current_stock * avg_cost),0) AS main_value, COALESCE(SUM(consumption_stock * avg_cost),0) AS consumption_value, COALESCE(SUM(CASE WHEN current_stock <= min_stock THEN 1 ELSE 0 END),0) AS low_stock_count FROM products WHERE is_active = 1";
    $statsParams = [];
    if (table_has_tenant($pdo, 'products')) { $statsSql .= " AND tenant_id = ?"; $statsParams[] = $tenantId; }
    $statsStmt = $pdo->prepare($statsSql); $statsStmt->execute($statsParams); $stats = $statsStmt->fetch();
    $summarySql = "SELECT p.id, p.name, p.unit, COALESCE(SUM(iii.quantity),0) AS issued_qty, COALESCE(SUM(iii.total_cost),0) AS issued_cost FROM inventory_issue_items iii INNER JOIN inventory_issues ii ON ii.id = iii.issue_id INNER JOIN products p ON p.id = iii.product_id WHERE ii.issue_date BETWEEN ? AND ?";
    $summaryParams = [$dateFrom, $dateTo];
    if (table_has_tenant($pdo, 'inventory_issues')) { $summarySql .= " AND ii.tenant_id = ?"; $summaryParams[] = $tenantId; }
    if ($productId > 0) { $summarySql .= " AND p.id = ?"; $summaryParams[] = $productId; }
    $summarySql .= " GROUP BY p.id, p.name, p.unit ORDER BY issued_cost DESC, p.name ASC";
    $summaryStmt = $pdo->prepare($summarySql); $summaryStmt->execute($summaryParams); $issueSummary = $summaryStmt->fetchAll();
    $issuesSql = "SELECT ii.*, u.full_name AS created_by_name, COUNT(iii.id) AS items_count, COALESCE(SUM(iii.total_cost),0) AS total_cost FROM inventory_issues ii LEFT JOIN users u ON u.id = ii.created_by LEFT JOIN inventory_issue_items iii ON iii.issue_id = ii.id WHERE ii.issue_date BETWEEN ? AND ?";
    $issuesParams = [$dateFrom, $dateTo];
    if (table_has_tenant($pdo, 'inventory_issues')) { $issuesSql .= " AND ii.tenant_id = ?"; $issuesParams[] = $tenantId; }
    if ($productId > 0) { $issuesSql .= " AND EXISTS (SELECT 1 FROM inventory_issue_items f WHERE f.issue_id = ii.id AND f.product_id = ?)"; $issuesParams[] = $productId; }
    $issuesSql .= " GROUP BY ii.id, ii.issue_number, ii.issue_date, ii.notes, ii.created_by, ii.created_at, u.full_name ORDER BY ii.issue_date DESC, ii.id DESC LIMIT 50";
    $issuesStmt = $pdo->prepare($issuesSql); $issuesStmt->execute($issuesParams); $issues = $issuesStmt->fetchAll();
} catch (PDOException $e) {
    $error_message = $e->getMessage();
    $products = []; $stats = ['main_value' => 0, 'consumption_value' => 0, 'low_stock_count' => 0]; $issueSummary = []; $issues = [];
}

if ($isPrintMode) {
    $printSubtitle = ar_text('\u0627\u0644\u0641\u062a\u0631\u0629') . ': ' . $dateFrom . ' - ' . $dateTo;
    $printOptions = [
        'compact' => true,
        'show_toolbar' => false,
        'page_margin' => '5mm',
        'body_class' => 'report-pro report-issues-print',
        'pdf_filename' => 'inventory-issues-' . $dateFrom . '-to-' . $dateTo . '.pdf',
    ];
    render_report_print_header($page_title, $printSubtitle, $printOptions);
} else {
    include '../../includes/header.php';
}
?>
<?php if ($isPrintMode): ?>
<style>
    .issue-screen-only { display: none !important; }
    .issue-summary-card { margin-bottom: 8px !important; }
    .issue-summary-card .card-header,
    .issue-summary-card .card-body { padding-top: 8px; padding-bottom: 8px; }
    .issue-summary-card table { font-size: 10px; }
    .issue-summary-card th,
    .issue-summary-card td { padding: 4px 6px !important; }
    .issue-summary-card .table-responsive { overflow: visible !important; }
    .issue-stats .card { margin-bottom: 8px !important; }
    .issue-stats .card-body { padding: 10px 12px !important; }
    .issue-stats .h3 { font-size: 18px !important; }
    .print-header { margin-bottom: 8px !important; }
</style>
<?php endif; ?>
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2 issue-screen-only">
        <div>
            <h2 class="mb-1"><?= ar_text('\u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a \u0625\u0644\u0649 \u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643') ?></h2>
            <p class="text-muted mb-0"><?= ar_text('\u064a\u062a\u0645 \u062a\u062e\u0641\u064a\u0636 \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a \u0648\u0632\u064a\u0627\u062f\u0629 \u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643 \u0645\u0639 \u0625\u062b\u0628\u0627\u062a \u062a\u0643\u0644\u0641\u0629 \u0627\u0644\u0645\u0648\u0627\u062f \u0627\u0644\u0645\u0633\u062a\u0647\u0644\u0643\u0629 \u0645\u062d\u0627\u0633\u0628\u064a\u064b\u0627.') ?></p>
        </div>
        <a href="index.php" class="btn btn-outline-primary"><i class="fas fa-box-open"></i> <?= ar_text('\u0627\u0644\u0631\u062c\u0648\u0639 \u0625\u0644\u0649 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a') ?></a>
    </div>

    <div class="row mb-4 issue-stats">
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0642\u064a\u0645\u0629 \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a') ?></div><div class="h3 mb-0"><?= number_format((float) $stats['main_value'], 2) ?> <?= ar_text('\u0631.\u0633') ?></div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0642\u064a\u0645\u0629 \u0645\u062e\u0632\u0646 \u0627\u0644\u0627\u0633\u062a\u0647\u0644\u0627\u0643') ?></div><div class="h3 mb-0 text-info"><?= number_format((float) $stats['consumption_value'], 2) ?> <?= ar_text('\u0631.\u0633') ?></div></div></div></div>
        <div class="col-md-4 mb-3"><div class="card h-100"><div class="card-body"><div class="text-muted mb-2"><?= ar_text('\u0645\u0646\u062a\u062c\u0627\u062a \u062a\u062d\u062a \u062d\u062f \u0627\u0644\u062a\u0646\u0628\u064a\u0647') ?></div><div class="h3 mb-0 text-warning"><?= (int) $stats['low_stock_count'] ?></div></div></div></div>
    </div>

    <div class="row">
        <div class="col-lg-5 mb-4 issue-screen-only"><div class="card"><div class="card-header"><?= ar_text('\u0623\u0645\u0631 \u0635\u0631\u0641 \u0645\u062e\u0632\u0646\u064a \u062c\u062f\u064a\u062f') ?></div><div class="card-body">
            <form method="POST" id="issueForm">
                <?= csrf_input() ?>
                <input type="hidden" name="action" value="add_issue">
                <input type="hidden" name="items_json" id="issueItemsJson" value="[]">
                <div class="mb-3"><label class="form-label"><?= ar_text('\u062a\u0627\u0631\u064a\u062e \u0627\u0644\u0635\u0631\u0641') ?></label><input type="date" class="form-control" name="issue_date" value="<?= date('Y-m-d') ?>"></div>
                <div class="row g-2 mb-3">
                    <div class="col-md-12"><label class="form-label"><?= ar_text('\u0627\u0644\u0645\u0646\u062a\u062c') ?></label><select class="form-select" id="issueProductSelect"><option value=""><?= ar_text('\u0627\u062e\u062a\u0631 \u0645\u0646\u062a\u062c\u064b\u0627...') ?></option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>" data-name="<?= htmlspecialchars($product['name']) ?>" data-main-stock="<?= (float) $product['current_stock'] ?>" data-avg-cost="<?= (float) $product['avg_cost'] ?>"><?= htmlspecialchars($product['name']) ?> | <?= ar_text('\u0631\u0626\u064a\u0633\u064a') ?>: <?= number_format((float) $product['current_stock'], 3) ?> | <?= ar_text('\u0627\u0633\u062a\u0647\u0644\u0627\u0643') ?>: <?= number_format((float) $product['consumption_stock'], 3) ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label"><?= ar_text('\u0627\u0644\u0643\u0645\u064a\u0629') ?></label><input type="number" class="form-control" id="issueQty" min="0.001" step="0.001" value="1"></div>
                    <div class="col-md-6"><label class="form-label"><?= ar_text('\u0645\u0644\u0627\u062d\u0638\u0629 \u0627\u0644\u0628\u0646\u062f') ?></label><input type="text" class="form-control" id="issueItemNotes" placeholder="<?= ar_text('\u0627\u062e\u062a\u064a\u0627\u0631\u064a') ?>"></div>
                    <div class="col-md-12"><button type="button" class="btn btn-outline-primary w-100" onclick="addIssueItem()"><?= ar_text('\u0625\u0636\u0627\u0641\u0629 \u0628\u0646\u062f \u0627\u0644\u0635\u0631\u0641') ?></button></div>
                </div>
                <div class="table-responsive mb-3"><table class="table table-bordered align-middle"><thead><tr><th><?= ar_text('\u0627\u0644\u0635\u0646\u0641') ?></th><th><?= ar_text('\u0627\u0644\u0643\u0645\u064a\u0629') ?></th><th><?= ar_text('\u0627\u0644\u062a\u0643\u0644\u0641\u0629') ?></th><th><?= ar_text('\u062d\u0630\u0641') ?></th></tr></thead><tbody id="issueItemsBody"></tbody></table></div>
                <div class="mb-3"><label class="form-label"><?= ar_text('\u0645\u0644\u0627\u062d\u0638\u0627\u062a \u0639\u0627\u0645\u0629') ?></label><textarea class="form-control" name="notes" rows="3" placeholder="<?= ar_text('\u0633\u0628\u0628 \u0627\u0644\u0635\u0631\u0641 \u0623\u0648 \u0627\u0644\u062c\u0647\u0629 \u0627\u0644\u0645\u0633\u062a\u0641\u064a\u062f\u0629') ?>"></textarea></div>
                <div class="d-flex justify-content-between align-items-center mb-3"><span><?= ar_text('\u0625\u062c\u0645\u0627\u0644\u064a \u0627\u0644\u062a\u0643\u0644\u0641\u0629') ?></span><strong id="issueTotalCost">0.00 <?= ar_text('\u0631.\u0633') ?></strong></div>
                <button type="submit" class="btn btn-primary w-100"><?= ar_text('\u062d\u0641\u0638 \u0623\u0645\u0631 \u0627\u0644\u0635\u0631\u0641') ?></button>
            </form>
        </div></div></div>

        <div class="col-lg-7 mb-4">
            <div class="card mb-4 issue-summary-card"><div class="card-header"><?= ar_text('\u0645\u0644\u062e\u0635 \u0627\u0644\u0645\u0648\u0627\u062f \u0627\u0644\u0645\u0635\u0631\u0648\u0641\u0629 \u062d\u0633\u0628 \u0627\u0644\u0641\u062a\u0631\u0629') ?></div><div class="card-body">
                <form method="GET" class="row g-3 mb-3 issue-screen-only"><div class="col-md-4"><label class="form-label"><?= ar_text('\u0645\u0646') ?></label><input type="date" class="form-control" name="date_from" value="<?= htmlspecialchars($dateFrom) ?>"></div><div class="col-md-4"><label class="form-label"><?= ar_text('\u0625\u0644\u0649') ?></label><input type="date" class="form-control" name="date_to" value="<?= htmlspecialchars($dateTo) ?>"></div><div class="col-md-4"><label class="form-label"><?= ar_text('\u0645\u0646\u062a\u062c \u0645\u062d\u062f\u062f') ?></label><select class="form-select" name="product_id"><option value="0"><?= ar_text('\u0643\u0644 \u0627\u0644\u0645\u0646\u062a\u062c\u0627\u062a') ?></option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>" <?= $productId === (int) $product['id'] ? 'selected' : '' ?>><?= htmlspecialchars($product['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-12 d-flex gap-2"><button type="submit" class="btn btn-outline-primary"><?= ar_text('\u062a\u062d\u062f\u064a\u062b') ?></button><?php if (!$isPrintMode): ?><a class="btn btn-outline-success" href="<?= htmlspecialchars(report_print_url()) ?>" target="_blank"><?= ar_text('\u0637\u0628\u0627\u0639\u0629') ?></a><?php endif; ?></div></form>
                <?php if ($issueSummary): ?><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th><?= ar_text('\u0627\u0644\u0645\u0646\u062a\u062c') ?></th><th><?= ar_text('\u0627\u0644\u0648\u062d\u062f\u0629') ?></th><th><?= ar_text('\u0625\u062c\u0645\u0627\u0644\u064a \u0627\u0644\u0645\u0635\u0631\u0648\u0641') ?></th><th><?= ar_text('\u062a\u0643\u0644\u0641\u0629 \u0627\u0644\u0635\u0631\u0641') ?></th></tr></thead><tbody><?php foreach ($issueSummary as $row): ?><tr><td><?= htmlspecialchars($row['name']) ?></td><td><?= htmlspecialchars($row['unit']) ?></td><td class="fw-bold"><?= number_format((float) $row['issued_qty'], 3) ?></td><td><?= number_format((float) $row['issued_cost'], 2) ?> <?= ar_text('\u0631.\u0633') ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-center text-muted py-4"><?= ar_text('\u0644\u0627 \u062a\u0648\u062c\u062f \u0623\u0648\u0627\u0645\u0631 \u0635\u0631\u0641 \u0636\u0645\u0646 \u0647\u0630\u0647 \u0627\u0644\u0641\u062a\u0631\u0629.') ?></div><?php endif; ?>
            </div></div>
            <div class="card issue-screen-only"><div class="card-header"><?= ar_text('\u0622\u062e\u0631 \u0623\u0648\u0627\u0645\u0631 \u0627\u0644\u0635\u0631\u0641 \u0627\u0644\u0645\u062e\u0632\u0646\u064a') ?></div><div class="card-body"><?php if ($issues): ?><div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th><?= ar_text('\u0631\u0642\u0645 \u0627\u0644\u0623\u0645\u0631') ?></th><th><?= ar_text('\u0627\u0644\u062a\u0627\u0631\u064a\u062e') ?></th><th><?= ar_text('\u0639\u062f\u062f \u0627\u0644\u0628\u0646\u0648\u062f') ?></th><th><?= ar_text('\u0625\u062c\u0645\u0627\u0644\u064a \u0627\u0644\u062a\u0643\u0644\u0641\u0629') ?></th><th><?= ar_text('\u0623\u0646\u0634\u0626 \u0628\u0648\u0627\u0633\u0637\u0629') ?></th><th><?= ar_text('\u0645\u0644\u0627\u062d\u0638\u0627\u062a') ?></th></tr></thead><tbody><?php foreach ($issues as $issue): ?><tr><td><strong><?= htmlspecialchars($issue['issue_number']) ?></strong></td><td><?= htmlspecialchars($issue['issue_date']) ?></td><td><?= (int) $issue['items_count'] ?></td><td><?= number_format((float) $issue['total_cost'], 2) ?> <?= ar_text('\u0631.\u0633') ?></td><td><?= htmlspecialchars($issue['created_by_name'] ?: '-') ?></td><td><?= htmlspecialchars($issue['notes'] ?: '-') ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="text-center text-muted py-4"><?= ar_text('\u0644\u0627 \u062a\u0648\u062c\u062f \u0623\u0648\u0627\u0645\u0631 \u0635\u0631\u0641 \u0645\u0633\u062c\u0644\u0629 \u062d\u062a\u0649 \u0627\u0644\u0622\u0646.') ?></div><?php endif; ?></div></div>
        </div>
    </div>
</div>
<script>
const issueCurrency = <?= json_encode(ar_text('\u0631.\u0633'), JSON_UNESCAPED_UNICODE) ?>;
const issueMainStockLabel = <?= json_encode(ar_text('\u0627\u0644\u0631\u0635\u064a\u062f \u0627\u0644\u0631\u0626\u064a\u0633\u064a \u0642\u0628\u0644 \u0627\u0644\u0635\u0631\u0641'), JSON_UNESCAPED_UNICODE) ?>;
const issueChooseProductLabel = <?= json_encode(ar_text('\u0627\u062e\u062a\u0631 \u0645\u0646\u062a\u062c\u064b\u0627 \u0623\u0648\u0644\u0627\u064b'), JSON_UNESCAPED_UNICODE) ?>;
const issueQuantityLabel = <?= json_encode(ar_text('\u0627\u0644\u0643\u0645\u064a\u0629 \u064a\u062c\u0628 \u0623\u0646 \u062a\u0643\u0648\u0646 \u0623\u0643\u0628\u0631 \u0645\u0646 \u0635\u0641\u0631'), JSON_UNESCAPED_UNICODE) ?>;
const issueQuantityStockLabel = <?= json_encode(ar_text('\u0627\u0644\u0643\u0645\u064a\u0629 \u0627\u0644\u0645\u0637\u0644\u0648\u0628\u0629 \u0623\u0643\u0628\u0631 \u0645\u0646 \u0627\u0644\u0631\u0635\u064a\u062f \u0627\u0644\u0645\u062a\u0627\u062d \u0641\u064a \u0627\u0644\u0645\u062e\u0632\u0646 \u0627\u0644\u0631\u0626\u064a\u0633\u064a'), JSON_UNESCAPED_UNICODE) ?>;
const issueDeleteLabel = <?= json_encode(ar_text('\u062d\u0630\u0641'), JSON_UNESCAPED_UNICODE) ?>;
const issueRequiredItemLabel = <?= json_encode(ar_text('\u0623\u0636\u0641 \u0628\u0646\u062f \u0635\u0631\u0641 \u0648\u0627\u062d\u062f\u064b\u0627 \u0639\u0644\u0649 \u0627\u0644\u0623\u0642\u0644'), JSON_UNESCAPED_UNICODE) ?>;

let issueItems = [];

function syncIssueItems() {
    document.getElementById('issueItemsJson').value = JSON.stringify(issueItems);
}

function updateIssueTotals() {
    const total = issueItems.reduce((sum, item) => sum + Number(item.total_cost || 0), 0);
    document.getElementById('issueTotalCost').textContent = total.toFixed(2) + ' ' + issueCurrency;
    syncIssueItems();
}

function renderIssueItems() {
    const body = document.getElementById('issueItemsBody');
    body.innerHTML = '';

    issueItems.forEach((item, index) => {
        body.innerHTML += `<tr>
            <td>${item.item_name}<div class="text-muted small">${issueMainStockLabel}: ${Number(item.main_stock).toFixed(3)}</div></td>
            <td>${Number(item.quantity).toFixed(3)}</td>
            <td>${Number(item.total_cost).toFixed(2)} ${issueCurrency}</td>
            <td><button type="button" class="btn btn-sm btn-outline-danger" onclick="removeIssueItem(${index})">${issueDeleteLabel}</button></td>
        </tr>`;
    });

    updateIssueTotals();
}

function addIssueItem() {
    const select = document.getElementById('issueProductSelect');
    const option = select.options[select.selectedIndex];

    if (!option.value) {
        alert(issueChooseProductLabel);
        return;
    }

    const quantity = parseFloat(document.getElementById('issueQty').value || '0');
    const mainStock = parseFloat(option.dataset.mainStock || '0');
    const avgCost = parseFloat(option.dataset.avgCost || '0');
    const notes = document.getElementById('issueItemNotes').value.trim();

    if (quantity <= 0) {
        alert(issueQuantityLabel);
        return;
    }

    if (quantity > mainStock) {
        alert(issueQuantityStockLabel);
        return;
    }

    issueItems.push({
        product_id: option.value,
        item_name: option.dataset.name,
        quantity: quantity,
        main_stock: mainStock,
        unit_cost: avgCost,
        total_cost: quantity * avgCost,
        notes: notes,
    });

    renderIssueItems();
    select.selectedIndex = 0;
    document.getElementById('issueQty').value = 1;
    document.getElementById('issueItemNotes').value = '';
}

function removeIssueItem(index) {
    issueItems.splice(index, 1);
    renderIssueItems();
}

document.getElementById('issueForm').addEventListener('submit', function(event) {
    syncIssueItems();
    if (issueItems.length === 0) {
        event.preventDefault();
        alert(issueRequiredItemLabel);
    }
});

updateIssueTotals();
</script>
<?php
if ($isPrintMode) {
    render_report_print_footer(true, $printOptions ?? []);
} else {
    include '../../includes/footer.php';
}
?>
