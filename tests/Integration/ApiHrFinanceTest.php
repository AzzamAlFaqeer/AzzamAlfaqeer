<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../../api/handlers/common.php';
require_once __DIR__ . '/../../api/handlers/invoices.php';
require_once __DIR__ . '/../../api/handlers/hr_finance.php';
require_once __DIR__ . '/../../api/handlers/operations.php';

/**
 * Vouchers, customer credit, adjustments, payroll and inventory issues through the API
 * handlers. Tenants 98 (VAT 0) and 99 (isolation), fixture ids 9801+.
 */
final class ApiHrFinanceTest extends TestCase
{
    private const T = 98;
    private const OTHER = 99;

    private static bool $ready = false;

    private function pdo(): PDO
    {
        $pdo = getTestDbConnection();
        if (!self::$ready) {
            self::$ready = true;
            $month = (int) date('n');
            $year = (int) date('Y');
            foreach ([self::T => 'hr-a', self::OTHER => 'hr-b'] as $tenant => $slug) {
                $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active') ON CONFLICT DO NOTHING")->execute([$tenant, $slug, $slug]);
                $pdo->prepare("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_type, period_value, period_name, start_date, end_date, status) VALUES (?, ?, 'monthly', ?, ?, ?, ?, 'open')")
                    ->execute([$tenant, $year, $month, 'HR period', date('Y-m-01'), date('Y-m-t')]);
                $pdo->prepare('INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, vat_rate) VALUES (?, ?, ?, 0)')->execute([$tenant, $slug, $slug]);
            }
            $pdo->exec("INSERT INTO customers (id, tenant_id, name, phone) VALUES (9801, 98, 'HR Customer', '0500009801')");
            $pdo->exec("INSERT INTO services (id, tenant_id, name, price, commission_percentage) VALUES (9802, 98, 'HR Wash', 200, 0)");
            $pdo->exec("INSERT INTO employees (id, tenant_id, name, phone, salary_type, base_salary) VALUES (9803, 98, 'HR Employee', '0500009803', 'fixed', 3000)");
            $pdo->exec("INSERT INTO products (id, tenant_id, name, unit, current_stock, min_stock, avg_cost, selling_price) VALUES (9804, 98, 'HR Oil', 'pcs', 10, 2, 10, 20)");
        }
        return $pdo;
    }

    private function asTenant(int $tenantId, string $role = 'admin'): PDO
    {
        $pdo = $this->pdo();
        $_SESSION = [];
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'ci_admin';
        $_SESSION['user_role'] = $role;
        $_SESSION['full_name'] = 'CI Admin';
        tenant_assign_session(tenant_resolve_row($pdo, $tenantId));
        return $pdo;
    }

    private function call(callable $handler): array
    {
        return api_dispatch($handler);
    }

    private function assertStatus(int $expected, array $response, string $label): void
    {
        $this->assertSame($expected, $response['status'], $label . ': got ' . $response['status'] . ' ' . json_encode($response['body'], JSON_UNESCAPED_UNICODE));
    }

    private function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    public function testVoucherLifecycle(): void
    {
        $pdo = $this->asTenant(self::T);
        $list = $this->call(fn () => api_payments($pdo, self::T, 'GET', [], []));
        $this->assertStatus(200, $list, 'list');
        $accounts = $list['body']['data']['accounts'];
        $this->assertTrue(count($accounts) > 0, 'chart of accounts is seeded');
        $codes = array_column($accounts, 'account_code');
        $this->assertFalse(in_array('1000', $codes, true), 'cash account is not selectable');
        $accountId = (int) $accounts[0]['id'];

        $receipt = $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'add_receipt', 'account_id' => $accountId, 'amount' => 50, 'date' => date('Y-m-d'), 'payment_method' => 'cash', 'person_name' => 'Payer']));
        $this->assertStatus(201, $receipt, 'add receipt');
        $payment = $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'add_payment', 'account_id' => $accountId, 'amount' => 30, 'date' => date('Y-m-d'), 'payment_method' => 'cash', 'person_name' => 'Payee']));
        $this->assertStatus(201, $payment, 'add payment');

        $list = $this->call(fn () => api_payments($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, count($list['body']['data']['receipts']));
        $this->assertSame(1, count($list['body']['data']['payments']));
        $receiptId = (int) $list['body']['data']['receipts'][0]['id'];
        $paymentId = (int) $list['body']['data']['payments'][0]['id'];

        $this->assertStatus(422, $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'add_receipt', 'account_id' => $accountId, 'amount' => 0, 'person_name' => 'X'])), 'zero amount');
        $this->assertStatus(422, $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'add_payment', 'account_id' => $accountId, 'amount' => 5])), 'payee required');
        $this->assertStatus(400, $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'nope'])), 'unknown action');

        $this->assertStatus(200, $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'reverse_receipt', 'voucher_id' => $receiptId, 'reason' => 'test'])), 'reverse receipt');
        $this->assertStatus(200, $this->call(fn () => api_payments($pdo, self::T, 'POST', [], ['action' => 'reverse_payment', 'voucher_id' => $paymentId, 'reason' => 'test'])), 'reverse payment');
        $list = $this->call(fn () => api_payments($pdo, self::T, 'GET', [], []));
        $this->assertTrue((int) $list['body']['data']['receipts'][0]['is_void'] === 1, 'receipt voided');

        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_payments($other, self::OTHER, 'GET', [], []))['body']['data']['receipts']), 'isolation');

        $pdo = $this->asTenant(self::T, 'unknown');
        $this->assertStatus(403, $this->call(fn () => api_payments($pdo, self::T, 'GET', [], [])), 'admin only');
    }

    public function testCustomerCreditListsOpenBalances(): void
    {
        $pdo = $this->asTenant(self::T);
        $inv = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], [
            'customer_id' => 9801, 'cash_paid' => 0, 'network_paid' => 0,
            'items' => [['type' => 'service', 'id' => 9802, 'name' => 'HR Wash', 'quantity' => 1, 'price' => 200]],
        ]));
        $this->assertStatus(201, $inv, 'invoice');

        $res = $this->call(fn () => api_customer_credit($pdo, self::T, 'GET', [], []));
        $this->assertStatus(200, $res, 'credit');
        $this->assertSame('200.00', $this->money($res['body']['data']['total_credit']));
        $this->assertSame(1, count($res['body']['data']['customers']));
        $this->assertSame('HR Customer', $res['body']['data']['customers'][0]['name']);
        $this->assertSame('0500009801', $res['body']['data']['customers'][0]['phone']);

        $none = $this->call(fn () => api_customer_credit($pdo, self::T, 'GET', ['date_from' => '2001-01-01', 'date_to' => '2001-12-31'], []));
        $this->assertSame(0, count($none['body']['data']['customers']));
    }

    public function testAdjustmentsAndPayroll(): void
    {
        $pdo = $this->asTenant(self::T);
        $month = date('Y-m');

        $advance = $this->call(fn () => api_employee_adjustments($pdo, self::T, 'POST', [], ['action_type' => 'add', 'employee_id' => 9803, 'adjustment_type' => 'advance', 'amount' => 500, 'date' => date('Y-m-d')]));
        $this->assertStatus(201, $advance, 'advance');
        $penalty = $this->call(fn () => api_employee_adjustments($pdo, self::T, 'POST', [], ['action_type' => 'add', 'employee_id' => 9803, 'adjustment_type' => 'penalty', 'amount' => 100, 'date' => date('Y-m-d'), 'notes' => 'late']));
        $this->assertStatus(201, $penalty, 'penalty');
        $this->assertStatus(422, $this->call(fn () => api_employee_adjustments($pdo, self::T, 'POST', [], ['action_type' => 'add', 'employee_id' => 9803, 'adjustment_type' => 'advance', 'amount' => 0])), 'zero advance');

        $list = $this->call(fn () => api_employee_adjustments($pdo, self::T, 'GET', [], []));
        $this->assertStatus(200, $list, 'adjustments list');
        $this->assertSame(2, count($list['body']['data']['adjustments']));
        $this->assertSame(1, count($list['body']['data']['employees']));

        $payroll = $this->call(fn () => api_payroll($pdo, self::T, 'GET', ['month' => $month], []));
        $this->assertStatus(200, $payroll, 'payroll');
        $card = $payroll['body']['data']['employees'][0];
        $this->assertSame('3000.00', $this->money($card['base_salary']));
        $this->assertSame('600.00', $this->money($card['total_adjustments']));
        $this->assertSame('2400.00', $this->money($card['net_salary']));

        $pay = $this->call(fn () => api_payroll($pdo, self::T, 'POST', [], ['action_type' => 'pay_salary', 'employee_id' => 9803, 'month' => $month, 'payment_method' => 'cash']));
        $this->assertStatus(201, $pay, 'pay salary');
        $this->assertStatus(409, $this->call(fn () => api_payroll($pdo, self::T, 'POST', [], ['action_type' => 'pay_salary', 'employee_id' => 9803, 'month' => $month])), 'second payment');

        $history = $this->call(fn () => api_payroll($pdo, self::T, 'GET', ['month' => $month], []))['body']['data']['history'];
        $this->assertSame(1, count($history));
        $this->assertSame('2400.00', $this->money($history[0]['net_salary']));

        $report = $this->call(fn () => api_payroll_report($pdo, self::T, 'GET', ['month' => $month], []));
        $this->assertSame('2400.00', $this->money($report['body']['data'][0]['net_salary']));
        $this->assertSame('100.00', $this->money($report['body']['data'][0]['penalties']));
        $this->assertSame('500.00', $this->money($report['body']['data'][0]['advances']));

        $this->assertStatus(200, $this->call(fn () => api_payroll($pdo, self::T, 'POST', [], ['action_type' => 'reverse_salary', 'salary_payment_id' => (int) $history[0]['id'], 'reason' => 'test'])), 'reverse salary');
        $history = $this->call(fn () => api_payroll($pdo, self::T, 'GET', ['month' => $month], []))['body']['data']['history'];
        $this->assertTrue((int) $history[0]['is_void'] === 1, 'salary reversed');

        $this->assertStatus(422, $this->call(fn () => api_payroll($pdo, self::T, 'GET', ['month' => 'bad'], [])), 'bad month');
        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_employee_adjustments($other, self::OTHER, 'GET', [], []))['body']['data']['adjustments']), 'isolation');
    }

    public function testInventoryIssues(): void
    {
        $pdo = $this->asTenant(self::T);
        $add = $this->call(fn () => api_inventory_issues($pdo, self::T, 'POST', [], ['action_type' => 'add', 'issue_date' => date('Y-m-d'), 'items' => [['product_id' => 9804, 'quantity' => 4]]]));
        $this->assertStatus(201, $add, 'issue');

        $list = $this->call(fn () => api_inventory_issues($pdo, self::T, 'GET', [], []));
        $this->assertStatus(200, $list, 'list');
        $data = $list['body']['data'];
        $this->assertSame(1, count($data['issues']));
        $this->assertSame(1, (int) $data['issues'][0]['items_count']);
        $this->assertSame('40.00', $this->money($data['issues'][0]['total_cost']));
        $this->assertSame(1, count($data['summary']));
        $this->assertSame('4.000', number_format((float) $data['summary'][0]['issued_qty'], 3, '.', ''));
        $this->assertSame('6.000', number_format((float) $data['products'][0]['current_stock'], 3, '.', ''));
        $this->assertSame('4.000', number_format((float) $data['products'][0]['consumption_stock'], 3, '.', ''));

        $this->assertStatus(409, $this->call(fn () => api_inventory_issues($pdo, self::T, 'POST', [], ['action_type' => 'add', 'items' => [['product_id' => 9804, 'quantity' => 100]]])), 'not enough stock');
        $this->assertStatus(422, $this->call(fn () => api_inventory_issues($pdo, self::T, 'POST', [], ['action_type' => 'add', 'items' => []])), 'empty issue');

        $pdo = $this->asTenant(self::T, 'unknown');
        $this->assertStatus(403, $this->call(fn () => api_inventory_issues($pdo, self::T, 'GET', [], [])), 'permission');
    }
}
