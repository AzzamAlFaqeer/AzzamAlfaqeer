<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';

/**
 * End-to-end business scenarios against a real PostgreSQL database.
 *
 * Each scenario runs the real transaction functions and then checks the
 * accounting invariants: balanced journal entries, correct account postings,
 * invoice/purchase balances, stock levels and tenant isolation.
 * Uses two synthetic tenants (90 and 91) with fixed ids.
 */
final class AccountingScenarioTest extends TestCase
{
    private const T1 = 90;
    private const T2 = 91;
    private const USER = 1;

    private static bool $ready = false;
    private static array $state = [];

    private function pdo(): PDO
    {
        $pdo = getTestDbConnection();
        if (!self::$ready) {
            self::$ready = true;
            $this->seed($pdo);
        }
        return $pdo;
    }

    private function seed(PDO $pdo): void
    {
        $month = (int) date('n');
        $year = (int) date('Y');
        $start = date('Y-m-01');
        $end = date('Y-m-t');

        foreach ([self::T1 => 'a', self::T2 => 'b'] as $tenant => $code) {
            $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active') ON CONFLICT DO NOTHING")
                ->execute([$tenant, 'Scenario ' . $code, 'scenario-' . $code]);
            $pdo->prepare("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_type, period_value, period_name, start_date, end_date, status) VALUES (?, ?, 'monthly', ?, ?, ?, ?, 'open')")
                ->execute([$tenant, $year, $month, 'Scenario period', $start, $end]);
        }

        $pdo->exec("INSERT INTO customers (id, tenant_id, name, phone) VALUES (9001, 90, 'Scenario Customer A', '0500000001'), (9002, 91, 'Scenario Customer B', '0500000002')");
        $pdo->exec("INSERT INTO employees (id, tenant_id, name, phone) VALUES (9003, 90, 'Scenario Employee', '0500000003')");
        $pdo->exec("INSERT INTO services (id, tenant_id, name, price, commission_percentage) VALUES (9004, 90, 'Scenario Wash', 200, 10)");
        $pdo->exec("INSERT INTO products (id, tenant_id, name, unit, current_stock, min_stock, avg_cost, selling_price) VALUES (9005, 90, 'Scenario Polish', 'pcs', 100, 5, 10, 25)");
        $pdo->exec("INSERT INTO suppliers (id, tenant_id, name) VALUES (9006, 90, 'Scenario Supplier')");
        $pdo->exec("INSERT INTO expense_categories (id, tenant_id, name) VALUES (9007, 90, 'Office rent')");
    }

    private function asTenant(int $tenantId): void
    {
        $pdo = $this->pdo();
        $_SESSION = [];
        $_SESSION['user_id'] = self::USER;
        $_SESSION['username'] = 'ci_admin';
        $_SESSION['user_role'] = 'admin';
        $_SESSION['full_name'] = 'CI Admin';
        tenant_assign_session(tenant_resolve_row($pdo, $tenantId));
    }

    /** @return array<string, array{0: string, 1: string}> account code => [debit, credit] */
    private function postings(string $referenceType, int $referenceId, int $tenantId = self::T1): array
    {
        $stmt = $this->pdo()->prepare("SELECT a.account_code, COALESCE(SUM(jel.debit), 0) AS d, COALESCE(SUM(jel.credit), 0) AS c FROM journal_entries je JOIN journal_entry_lines jel ON jel.journal_entry_id = je.id JOIN accounts a ON a.id = jel.account_id WHERE je.tenant_id = ? AND je.reference_type = ? AND je.reference_id = ? GROUP BY a.account_code");
        $stmt->execute([$tenantId, $referenceType, $referenceId]);
        $out = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $out[$row['account_code']] = [number_format((float) $row['d'], 2, '.', ''), number_format((float) $row['c'], 2, '.', '')];
        }
        return $out;
    }

    private function assertBalanced(string $referenceType, int $referenceId, int $tenantId = self::T1): void
    {
        $debit = 0.0;
        $credit = 0.0;
        foreach ($this->postings($referenceType, $referenceId, $tenantId) as [$d, $c]) {
            $debit += (float) $d;
            $credit += (float) $c;
        }
        $this->assertGreaterThan(0, $debit, "{$referenceType}#{$referenceId} has no journal lines");
        $this->assertSame(number_format($debit, 2, '.', ''), number_format($credit, 2, '.', ''), "{$referenceType}#{$referenceId} is not balanced");
    }

    private function row(string $sql, array $params): array
    {
        $stmt = $this->pdo()->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : [];
    }

    private function invoicePayload(array $overrides = []): array
    {
        return array_merge([
            'tenant_id' => self::T1,
            'customer_id' => 9001,
            'employee_id' => 9003,
            'created_by' => self::USER,
            'invoice_date' => date('Y-m-d'),
            'items' => [
                ['type' => 'service', 'id' => 9004, 'name' => 'Scenario Wash', 'quantity' => 1, 'price' => 200],
                ['type' => 'product', 'id' => 9005, 'name' => 'Scenario Polish', 'quantity' => 2, 'price' => 50],
            ],
            'cash_paid' => 100,
            'network_paid' => 50,
        ], $overrides);
    }

    private function expectFailure(callable $fn, string $label): string
    {
        try {
            $fn();
        } catch (Throwable $e) {
            return $e->getMessage();
        }
        $this->fail($label . ' should have been rejected');
    }

    public function testInvoicePostsBalancedEntryAndBalances(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $result = create_invoice_transaction($pdo, $this->invoicePayload());
        $id = (int) $result['invoice_id'];
        self::$state['invoice1'] = $id;

        $invoice = $this->row('SELECT subtotal, discount, total_amount, cash_paid, network_paid, remaining_credit, status FROM invoices WHERE id = ? AND tenant_id = ?', [$id, self::T1]);
        $this->assertSame('300.00', number_format((float) $invoice['subtotal'], 2, '.', ''));
        $this->assertSame('300.00', number_format((float) $invoice['total_amount'], 2, '.', ''));
        $this->assertSame('150.00', number_format((float) $invoice['remaining_credit'], 2, '.', ''));
        $this->assertSame('partial', $invoice['status']);

        $this->assertBalanced('invoice', $id);
        $p = $this->postings('invoice', $id);
        $this->assertSame(['100.00', '0.00'], $p['1000']);
        $this->assertSame(['50.00', '0.00'], $p['1010']);
        $this->assertSame(['150.00', '0.00'], $p['1100']);
        $this->assertSame(['0.00', '200.00'], $p['4000']);
        $this->assertSame(['0.00', '100.00'], $p['4010']);

        $customer = $this->row('SELECT total_credit FROM customers WHERE id = 9001', []);
        $this->assertSame('150.00', number_format((float) $customer['total_credit'], 2, '.', ''));

        $commission = $this->row("SELECT amount, status FROM employee_commissions WHERE invoice_id = ?", [$id]);
        $this->assertSame('20.00', number_format((float) $commission['amount'], 2, '.', ''));
    }

    public function testInvoiceWithDiscountStaysBalancedAndBooksNetRevenue(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $result = create_invoice_transaction($pdo, $this->invoicePayload([
            'items' => [['type' => 'service', 'id' => 9004, 'name' => 'Scenario Wash', 'quantity' => 1, 'price' => 300]],
            'discount' => 50,
            'cash_paid' => 250,
            'network_paid' => 0,
        ]));
        $id = (int) $result['invoice_id'];
        self::$state['invoiceDiscount'] = $id;

        $invoice = $this->row('SELECT total_amount, remaining_credit, status FROM invoices WHERE id = ?', [$id]);
        $this->assertSame('250.00', number_format((float) $invoice['total_amount'], 2, '.', ''));
        $this->assertSame('paid', $invoice['status']);

        $this->assertBalanced('invoice', $id);
        $this->assertSame(['0.00', '250.00'], $this->postings('invoice', $id)['4000']);
    }

    public function testInvoiceValidationRules(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload(['discount' => 500])), 'discount above subtotal');
        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload(['cash_paid' => 400])), 'overpayment');
        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload(['items' => []])), 'no items');
        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload(['invoice_date' => '2026-13-45'])), 'bad date');
        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload([
            'items' => [['type' => 'product', 'id' => 9005, 'name' => 'Scenario Polish', 'quantity' => 1, 'price' => 25, 'product_used' => 100000]],
            'cash_paid' => 0, 'network_paid' => 0,
        ])), 'more product than in stock');
    }

    public function testCustomerPaymentReducesBalanceAndPostsEntry(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);
        $invoiceId = self::$state['invoice1'] ?? $this->fail('invoice scenario must run first');

        $result = record_customer_payment($pdo, ['tenant_id' => self::T1, 'invoice_id' => $invoiceId, 'amount' => 100, 'payment_method' => 'cash', 'received_by' => self::USER]);
        $this->assertSame('50.00', number_format((float) $result['remaining_credit'], 2, '.', ''));
        $this->assertSame('partial', $result['status']);

        $this->assertBalanced('customer_payment', $invoiceId);
        $p = $this->postings('customer_payment', $invoiceId);
        $this->assertSame(['100.00', '0.00'], $p['1000']);
        $this->assertSame(['0.00', '100.00'], $p['1100']);

        $this->expectFailure(fn () => record_customer_payment($pdo, ['tenant_id' => self::T1, 'invoice_id' => $invoiceId, 'amount' => 60, 'payment_method' => 'cash', 'received_by' => self::USER]), 'payment above remaining');

        $final = record_customer_payment($pdo, ['tenant_id' => self::T1, 'invoice_id' => $invoiceId, 'amount' => 50, 'payment_method' => 'network', 'received_by' => self::USER]);
        $this->assertSame('paid', $final['status']);
    }

    public function testInvoiceWithPaymentsCannotBeVoidedButDiscountedInvoiceCan(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);
        $withPayments = self::$state['invoice1'] ?? $this->fail('invoice scenario must run first');
        $discounted = self::$state['invoiceDiscount'] ?? $this->fail('discount scenario must run first');

        $this->expectFailure(fn () => void_invoice_transaction($pdo, $withPayments, 'test', self::USER, self::T1), 'void with payments');

        void_invoice_transaction($pdo, $discounted, 'scenario void', self::USER, self::T1);
        $this->assertSame('1', (string) $this->row('SELECT is_void FROM invoices WHERE id = ?', [$discounted])['is_void']);
        $this->assertBalanced('invoice_void', $discounted);
        $p = $this->postings('invoice_void', $discounted);
        $this->assertSame(['250.00', '0.00'], $p['4000']);
        $this->assertSame(['0.00', '250.00'], $p['1000']);

        $this->expectFailure(fn () => void_invoice_transaction($pdo, $discounted, 'again', self::USER, self::T1), 'void twice');
    }

    public function testTenantIsolation(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);
        $invoiceId = self::$state['invoice1'] ?? $this->fail('invoice scenario must run first');

        $this->expectFailure(fn () => create_invoice_transaction($pdo, $this->invoicePayload(['customer_id' => 9002])), 'invoice for another tenant customer');

        $this->asTenant(self::T2);
        $this->expectFailure(fn () => record_customer_payment($pdo, ['tenant_id' => self::T2, 'invoice_id' => $invoiceId, 'amount' => 1, 'payment_method' => 'cash', 'received_by' => self::USER]), 'payment on another tenant invoice');
        $this->expectFailure(fn () => void_invoice_transaction($pdo, $invoiceId, 'x', self::USER, self::T2), 'void another tenant invoice');
        $this->asTenant(self::T1);
    }

    public function testPurchaseUpdatesStockCostAndSupplierBalance(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $result = record_purchase($pdo, [
            'tenant_id' => self::T1,
            'supplier_id' => 9006,
            'paper_invoice_number' => 'SC-P-1',
            'purchase_date' => date('Y-m-d'),
            'cash_paid' => 50,
            'network_paid' => 0,
            'created_by' => self::USER,
            'items' => [['product_id' => 9005, 'item_name' => 'Scenario Polish', 'quantity' => 10, 'unit_cost' => 20]],
        ]);
        $purchaseId = (int) $result['purchase_id'];
        self::$state['purchase'] = $purchaseId;

        $purchase = $this->row('SELECT total_amount, remaining_amount FROM purchases WHERE id = ?', [$purchaseId]);
        $this->assertSame('200.00', number_format((float) $purchase['total_amount'], 2, '.', ''));
        $this->assertSame('150.00', number_format((float) $purchase['remaining_amount'], 2, '.', ''));

        $this->assertBalanced('purchase', $purchaseId);
        $p = $this->postings('purchase', $purchaseId);
        $this->assertSame(['200.00', '0.00'], $p['1200']);
        $this->assertSame(['0.00', '50.00'], $p['1000']);
        $this->assertSame(['0.00', '150.00'], $p['2100']);

        // Weighted average: (100 x 10 + 10 x 20) / 110 = 10.91, stock 110 (no invoice consumed stock).
        $product = $this->row('SELECT current_stock, avg_cost FROM products WHERE id = 9005', []);
        $this->assertSame('110.000', number_format((float) $product['current_stock'], 3, '.', ''));
        $this->assertSame('10.91', number_format((float) $product['avg_cost'], 2, '.', ''));

        $pay = record_supplier_payment($pdo, ['tenant_id' => self::T1, 'supplier_id' => 9006, 'purchase_id' => $purchaseId, 'amount' => 100, 'payment_method' => 'cash', 'paid_by' => self::USER]);
        $this->assertSame('50.00', number_format((float) $pay['remaining_amount'], 2, '.', ''));
        $sp = $this->postings('supplier_payment', $purchaseId);
        $this->assertSame(['100.00', '0.00'], $sp['2100']);

        $this->expectFailure(fn () => record_supplier_payment($pdo, ['tenant_id' => self::T1, 'supplier_id' => 9006, 'purchase_id' => $purchaseId, 'amount' => 60, 'payment_method' => 'cash', 'paid_by' => self::USER]), 'supplier overpayment');
    }

    public function testPurchaseValidationMessagesAndRules(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);
        $base = ['tenant_id' => self::T1, 'supplier_id' => 9006, 'paper_invoice_number' => 'SC-P-X', 'created_by' => self::USER, 'items' => [['product_id' => 9005, 'item_name' => 'x', 'quantity' => 1, 'unit_cost' => 5]]];

        $this->assertContains('فاتورة', [mb_substr($this->expectFailure(fn () => record_purchase($pdo, array_merge($base, ['paper_invoice_number' => ''])), 'missing paper number'), 6, 6)]);
        $this->expectFailure(fn () => record_purchase($pdo, array_merge($base, ['items' => []])), 'no items');
        $this->expectFailure(fn () => record_purchase($pdo, array_merge($base, ['cash_paid' => 999])), 'paid above total');
        $this->expectFailure(fn () => record_purchase($pdo, array_merge($base, ['supplier_id' => 9999])), 'unknown supplier');
        $this->expectFailure(fn () => record_purchase($pdo, array_merge($base, ['items' => [['product_id' => 9005, 'item_name' => 'x', 'quantity' => 0, 'unit_cost' => 5]]])), 'zero quantity');
    }

    public function testExpenseAndItsReversal(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $result = record_expense_transaction($pdo, [
            'tenant_id' => self::T1, 'category_id' => 9007, 'amount' => 75, 'expense_date' => date('Y-m-d'),
            'description' => 'Scenario rent', 'payment_method' => 'cash', 'paid_by' => self::USER, 'created_by' => self::USER,
        ]);
        $expenseId = (int) $result['expense_id'];

        $this->assertBalanced('expense', $expenseId);
        $p = $this->postings('expense', $expenseId);
        $this->assertSame(['75.00', '0.00'], $p['5200'], 'a general expense belongs in operating expenses (5200)');
        $this->assertSame(['0.00', '75.00'], $p['1000']);

        $this->expectFailure(fn () => record_expense_transaction($pdo, ['tenant_id' => self::T1, 'category_id' => 9007, 'amount' => 0, 'payment_method' => 'cash', 'paid_by' => self::USER, 'created_by' => self::USER]), 'zero expense');
        $this->expectFailure(fn () => record_expense_transaction($pdo, ['tenant_id' => self::T1, 'category_id' => 9007, 'amount' => 5, 'payment_method' => 'card', 'paid_by' => self::USER, 'created_by' => self::USER]), 'bad payment method');

        reverse_expense_transaction($pdo, $expenseId, 'scenario reversal', self::USER);
        $this->assertBalanced('expense_reverse', $expenseId);
        $this->expectFailure(fn () => reverse_expense_transaction($pdo, $expenseId, 'again', self::USER), 'reverse twice');
    }

    public function testInventoryIssueMovesStockToConsumption(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);

        $before = $this->row('SELECT current_stock, consumption_stock, avg_cost FROM products WHERE id = 9005', []);
        $result = record_inventory_issue($pdo, ['tenant_id' => self::T1, 'created_by' => self::USER, 'items' => [['product_id' => 9005, 'quantity' => 5]]]);
        $after = $this->row('SELECT current_stock, consumption_stock FROM products WHERE id = 9005', []);

        $this->assertSame(number_format((float) $before['current_stock'] - 5, 3, '.', ''), number_format((float) $after['current_stock'], 3, '.', ''));
        $this->assertSame(number_format((float) $before['consumption_stock'] + 5, 3, '.', ''), number_format((float) $after['consumption_stock'], 3, '.', ''));

        $expectedCost = number_format(5 * round((float) $before['avg_cost'], 2), 2, '.', '');
        $this->assertSame($expectedCost, number_format((float) $result['total_cost'], 2, '.', ''));
        $this->assertBalanced('inventory_issue', (int) $result['issue_id']);
        $p = $this->postings('inventory_issue', (int) $result['issue_id']);
        $this->assertSame([$expectedCost, '0.00'], $p['5000']);
        $this->assertSame(['0.00', $expectedCost], $p['1200']);

        $this->expectFailure(fn () => record_inventory_issue($pdo, ['tenant_id' => self::T1, 'created_by' => self::USER, 'items' => [['product_id' => 9005, 'quantity' => 100000]]]), 'issue above stock');
    }

    public function testWholeLedgerIsBalancedPerTenant(): void
    {
        $this->pdo();
        foreach ([self::T1, self::T2] as $tenant) {
            $totals = $this->row('SELECT COALESCE(SUM(jel.debit), 0) AS d, COALESCE(SUM(jel.credit), 0) AS c FROM journal_entry_lines jel WHERE jel.tenant_id = ?', [$tenant]);
            $this->assertSame(number_format((float) $totals['d'], 2, '.', ''), number_format((float) $totals['c'], 2, '.', ''), "tenant {$tenant} ledger is out of balance");
        }

        $headers = $this->row('SELECT COUNT(*) AS n FROM journal_entries je WHERE je.tenant_id = ? AND je.total_debit <> je.total_credit', [self::T1]);
        $this->assertSame('0', (string) $headers['n']);

        // Trial balance identity: assets + expenses = liabilities + equity + revenue.
        $rows = $this->pdo()->prepare("SELECT a.account_type, SUM(jel.debit - jel.credit) AS net FROM journal_entry_lines jel JOIN accounts a ON a.id = jel.account_id WHERE jel.tenant_id = ? GROUP BY a.account_type");
        $rows->execute([self::T1]);
        $net = 0.0;
        foreach ($rows->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $net += (float) $row['net'];
        }
        $this->assertSame('0.00', number_format($net, 2, '.', ''));
    }

    public function testRolePermissions(): void
    {
        $this->assertSame(['*'], default_role_permissions('admin'));
        $this->assertFalse(in_array('products', default_role_permissions('employee'), true), 'employees must not manage products');
        $this->assertTrue(in_array('invoices', default_role_permissions('employee'), true));
        $this->assertTrue(in_array('reports', default_role_permissions('accountant'), true));
        $this->assertSame([], default_role_permissions('unknown'));
    }

    public function testDefaultAccountNamesMatchReportMapping(): void
    {
        $pdo = $this->pdo();
        $this->asTenant(self::T1);
        ensure_default_accounts($pdo);
        $payroll = $this->row("SELECT account_name FROM accounts WHERE tenant_id = ? AND account_code = '5100'", [self::T1]);
        $operating = $this->row("SELECT account_name FROM accounts WHERE tenant_id = ? AND account_code = '5200'", [self::T1]);
        $this->assertSame('مصروفات الرواتب', $payroll['account_name'], '5100 is payroll in the P&L report');
        $this->assertSame('مصروفات تشغيلية', $operating['account_name'], '5200 is operating expenses in the P&L report');
    }
}
