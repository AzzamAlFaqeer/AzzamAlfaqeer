<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_admin();
require_valid_csrf();

$entryDate = date('Y-m-d');

$userId = current_user_id();
$tenantId = current_tenant_id();

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'save') {
        $entryDate = trim($_POST['entry_date'] ?? date('Y-m-d'));
        $description = trim($_POST['description'] ?? '');
        
        $lines = [];
        $totalDebit = 0;
        $totalCredit = 0;
        
        $accountCodes = $_POST['account_code'] ?? [];
        $debits = $_POST['debit'] ?? [];
        $credits = $_POST['credit'] ?? [];
        $lineDescriptions = $_POST['line_description'] ?? [];
        
        if (!is_array($accountCodes)) {
            $accountCodes = [];
            $debits = [];
            $credits = [];
            $lineDescriptions = [];
            foreach ($_POST as $key => $value) {
                if (preg_match('/^account_code\[(\d+)\]$/', $key, $m)) {
                    $accountCodes[$m[1]] = $value;
                } elseif (preg_match('/^debit\[(\d+)\]$/', $key, $m)) {
                    $debits[$m[1]] = $value;
                } elseif (preg_match('/^credit\[(\d+)\]$/', $key, $m)) {
                    $credits[$m[1]] = $value;
                } elseif (preg_match('/^line_description\[(\d+)\]$/', $key, $m)) {
                    $lineDescriptions[$m[1]] = $value;
                }
            }
        }
        
        $accountCodes = array_values($accountCodes);
        $debits = array_values($debits);
        $credits = array_values($credits);
        $lineDescriptions = array_values($lineDescriptions);
        
        for ($i = 0; $i < count($accountCodes); $i++) {
            $code = trim($accountCodes[$i] ?? '');
            $debit = round((float) ($debits[$i] ?? 0), 2);
            $credit = round((float) ($credits[$i] ?? 0), 2);
            $lineDesc = trim($lineDescriptions[$i] ?? '');
            
            if ($code && ($debit > 0 || $credit > 0)) {
                $lines[] = [
                    'account_code' => $code,
                    'debit' => $debit,
                    'credit' => $credit,
                    'description' => $lineDesc,
                ];
                $totalDebit += $debit;
                $totalCredit += $credit;
            }
        }
        
        if (empty($lines)) {
            $error = 'يجب إضافة بند واحد على الأقل';
        } elseif (round($totalDebit, 2) !== round($totalCredit, 2)) {
            $error = 'القيود غير متوازنة. المدينين: ' . number_format($totalDebit, 2) . ' | الدائنين: ' . number_format($totalCredit, 2) . ' | الفرق: ' . number_format($totalDebit - $totalCredit, 2);
        } elseif (empty($description)) {
            $error = 'الوصف مطلوب';
        } else {
            $entryId = create_journal_entry($pdo, [
                'tenant_id' => $tenantId,
                'entry_date' => $entryDate,
                'description' => $description,
                'reference_type' => 'manual',
                'created_by' => $userId,
            ], $lines);
            
            if ($entryId) {
                $message = 'تم حفظ القيد رقم ' . $entryId;
            } else {
                $error = 'فشل حفظ القيد. تحقق من صحة أكواد الحسابات';
            }
        }
    }
}

$accountsStmt = $pdo->prepare("
    SELECT account_code, account_name 
    FROM accounts 
    WHERE is_active = 1 
    ORDER BY account_code
");
$accountsStmt->execute();
$accounts = $accountsStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>قيد يومية يدوي</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css" rel="stylesheet">
    <style>
        body { background: #f5f5f5; }
        .entry-row { animation: fadeIn 0.3s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }
        .balance-ok { border-color: #198754 !important; }
        .balance-bad { border-color: #dc3545 !important; }
    </style>
</head>
<body>
    <?php include '../../includes/header.php'; ?>
    
    <div class="container py-4">
        <div class="row">
            <div class="col-lg-10 mx-auto">
                <div class="card shadow-sm">
                    <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">قيد يومية يدوي</h5>
                        <div>
                            <a href="journal.php" class="btn btn-sm btn-light">العودة للقيود</a>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($message): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
                        <?php endif; ?>
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        
                        <form method="POST" id="entryForm">
                            <?php echo csrf_input(); ?>
                            <input type="hidden" name="action" value="save">
                            
                            <div class="row mb-4">
                                <div class="col-md-4">
                                    <label class="form-label">التاريخ</label>
                                    <input type="date" name="entry_date" class="form-control" value="<?php echo htmlspecialchars($entryDate ?? date('Y-m-d')); ?>" required>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">الوصف</label>
                                    <input type="text" name="description" class="form-control" placeholder="وصف القيد" required>
                                </div>
                            </div>
                            
                            <table class="table table-bordered" id="linesTable">
                                <thead class="table-light">
                                    <tr>
                                        <th style="width: 40%">الحساب</th>
                                        <th style="width: 20%">مدين</th>
                                        <th style="width: 20%">دائن</th>
                                        <th style="width: 18%">البيان</th>
                                        <th style="width: 2%"></th>
                                    </tr>
                                </thead>
                                <tbody id="linesBody">
                                </tbody>
                            </table>
                            
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="addLine()">+ إضافة بند</button>
                            
                            <hr>
                            
                            <div class="row">
                                <div class="col-md-4 ms-auto">
                                    <table class="table table-sm">
                                        <tr>
                                            <td><strong>إجمالي المدينين:</strong></td>
                                            <td class="text-end" id="totalDebit">0.00</td>
                                        </tr>
                                        <tr>
                                            <td><strong>إجمالي الدائنين:</strong></td>
                                            <td class="text-end" id="totalCredit">0.00</td>
                                        </tr>
                                        <tr class="<?php echo isset($totalDebit) && isset($totalCredit) && round($totalDebit ?? 0, 2) === round($totalCredit ?? 0, 2) ? 'table-success' : 'table-danger'; ?>">
                                            <td><strong>الفرق:</strong></td>
                                            <td class="text-end" id="difference">0.00</td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                            
                            <div class="text-end">
                                <button type="submit" class="btn btn-success" id="saveBtn" disabled>حفظ القيد</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        const accounts = <?php echo json_encode($accounts); ?>;
        let lineCount = 0;
        
        function createAccountSelect(index) {
            let html = '<select name="account_code[' + index + ']" class="form-select form-select-sm" onchange="calculateTotals()" required>';
            html += '<option value="">اختر الحساب</option>';
            accounts.forEach(acc => {
                html += '<option value="' + acc.account_code + '">' + acc.account_code + ' - ' + acc.account_name + '</option>';
            });
            html += '</select>';
            return html;
        }
        
        function addLine() {
            lineCount++;
            const tbody = document.getElementById('linesBody');
            const row = document.createElement('tr');
            row.className = 'entry-row';
            row.id = 'line_' + lineCount;
            row.innerHTML = '<td>' + createAccountSelect(lineCount) + '</td>' +
                '<td><input type="number" name="debit[' + lineCount + ']" class="form-control form-control-sm text-end debit-input" step="0.01" min="0" value="0" onchange="calculateTotals()"></td>' +
                '<td><input type="number" name="credit[' + lineCount + ']" class="form-control form-control-sm text-end credit-input" step="0.01" min="0" value="0" onchange="calculateTotals()"></td>' +
                '<td><input type="text" name="line_description[' + lineCount + ']" class="form-control form-control-sm" placeholder="البيان"></td>' +
                '<td><button type="button" class="btn btn-outline-danger btn-sm" onclick="removeLine(' + lineCount + ')">×</button></td>';
            tbody.appendChild(row);
        }
        
        function removeLine(id) {
            document.getElementById('line_' + id).remove();
            calculateTotals();
        }
        
        function calculateTotals() {
            let totalDebit = 0, totalCredit = 0;
            document.querySelectorAll('.debit-input').forEach(el => totalDebit += parseFloat(el.value) || 0);
            document.querySelectorAll('.credit-input').forEach(el => totalCredit += parseFloat(el.value) || 0);
            
            document.getElementById('totalDebit').textContent = totalDebit.toFixed(2);
            document.getElementById('totalCredit').textContent = totalCredit.toFixed(2);
            document.getElementById('difference').textContent = (totalDebit - totalCredit).toFixed(2);
            
            const diff = totalDebit - totalCredit;
            const diffEl = document.getElementById('difference');
            const saveBtn = document.getElementById('saveBtn');
            
            if (Math.abs(diff) < 0.01 && totalDebit > 0) {
                diffEl.parentElement.className = 'table-success';
                saveBtn.disabled = false;
            } else {
                diffEl.parentElement.className = 'table-danger';
                saveBtn.disabled = true;
            }
        }
        
        // Add initial lines
        addLine();
        addLine();
    </script>
    
    <?php include '../../includes/footer.php'; ?>
</body>
</html>