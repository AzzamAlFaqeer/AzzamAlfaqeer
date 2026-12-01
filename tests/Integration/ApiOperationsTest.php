<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../../api/handlers/common.php';
require_once __DIR__ . '/../../api/handlers/invoices.php';
require_once __DIR__ . '/../../api/handlers/operations.php';

/**
 * POS checkout, cash transfers, customer statement and payroll report through the
 * API handlers. Tenants 96 (VAT 0) and 97 (isolation), fixture ids 9601+.
 */
final class ApiOperationsTest extends TestCase
{
    private const T = 96;
    private const OTHER = 97;

    private static bool $ready = false;

    private function pdo(): PDO
    {
        $pdo = getTestDbConnection();
        if (!self::$ready) {
            self::$ready = true;
            $month = (int) date('n');
            $year = (int) date('Y');
            foreach ([self::T => 'ops-a', self::OTHER => 'ops-b'] as $tenant => $slug) {
                $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active') ON CONFLICT DO NOTHING")->execute([$tenant, $slug, $slug]);
                $pdo->prepare("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_type, period_value, period_name, start_date, end_date, status) VALUES (?, ?, 'monthly', ?, ?, ?, ?, 'open')")
                    ->execute([$tenant, $year, $month, 'Ops period', date('Y-m-01'), date('Y-m-t')]);
                $pdo->prepare('INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, vat_rate) VALUES (?, ?, ?, 0)')->execute([$tenant, $slug, $slug]);
            }
            $pdo->exec("INSERT INTO customers (id, tenant_id, name, phone) VALUES (9601, 96, 'Ops Customer', '0500009601'), (9605, 97, 'Ops Other', '0500009605')");
            $pdo->exec("INSERT INTO services (id, tenant_id, name, price, commission_percentage) VALUES (9602, 96, 'Ops Wash', 120, 0)");
            $pdo->exec("INSERT INTO employees (id, tenant_id, name, phone, salary_type, base_salary) VALUES (9603, 96, 'Ops Employee', '0500009603', 'fixed', 3000)");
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

    public function testPosCheckoutCreatesAnInvoiceFromTheCart(): void
    {
        $pdo = $this->asTenant(self::T);
        $cart = [
            'customer_id' => 9601,
            'plate_number' => 'OPS 1234',
            'car_name' => 'Ops Car',
            'car_type' => 'sedan',
            'discount' => 20,
            'cash_paid' => 100,
            'network_paid' => 0,
            'items' => [['service_id' => 9602, 'name' => 'Ops Wash', 'price' => 120, 'qty' => 2, 'total' => 240]],
        ];
        $res = $this->call(fn () => api_pos_checkout($pdo, self::T, 'POST', [], $cart));
        $this->assertStatus(201, $res, 'pos checkout');
        $id = (int) $res['body']['data']['invoice_id'];

        $row = $pdo->prepare('SELECT total_amount, cash_paid, remaining_credit, customer_car_id FROM invoices WHERE id = ? AND tenant_id = 96');
        $row->execute([$id]);
        $invoice = $row->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('220.00', $this->money($invoice['total_amount']));
        $this->assertSame('120.00', $this->money($invoice['remaining_credit']));
        $this->assertTrue((int) $invoice['customer_car_id'] > 0, 'the plate creates the customer car');

        $this->assertStatus(422, $this->call(fn () => api_pos_checkout($pdo, self::T, 'POST', [], ['customer_id' => 9601, 'items' => []])), 'empty cart');
        $this->assertStatus(405, $this->call(fn () => api_pos_checkout($pdo, self::T, 'GET', [], [])), 'GET not allowed');
        $this->assertStatus(403, $this->call(function () use ($pdo, $cart) {
            $_SESSION['user_role'] = 'unknown';
            return api_pos_checkout($pdo, self::T, 'POST', [], $cart);
        }), 'permission');
    }

    public function testCashTransferLifecycle(): void
    {
        $pdo = $this->asTenant(self::T);
        $add = $this->call(fn () => api_expense_transfers($pdo, self::T, 'POST', [], ['action_type' => 'add', 'amount' => 75, 'to_branch' => 'Bank Window', 'notes' => 'ops']));
        $this->assertStatus(201, $add, 'add transfer');
        $id = (int) $add['body']['data']['transfer_id'];

        $list = $this->call(fn () => api_expense_transfers($pdo, self::T, 'GET', [], []));
        $this->assertStatus(200, $list, 'list');
        $this->assertSame(1, count($list['body']['data']));
        $this->assertSame('completed', $list['body']['data'][0]['status']);
        $this->assertSame('Bank Window', $list['body']['data'][0]['received_by_name']);

        $this->assertStatus(422, $this->call(fn () => api_expense_transfers($pdo, self::T, 'POST', [], ['action_type' => 'add', 'amount' => 0, 'received_by_name' => 'X'])), 'zero amount');
        $this->assertStatus(422, $this->call(fn () => api_expense_transfers($pdo, self::T, 'POST', [], ['action_type' => 'add', 'amount' => 5])), 'receiver required');

        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_expense_transfers($other, self::OTHER, 'GET', [], []))['body']['data']), 'other tenant sees nothing');

        $pdo = $this->asTenant(self::T);
        $rev = $this->call(fn () => api_expense_transfers($pdo, self::T, 'POST', [], ['action_type' => 'reverse', 'id' => $id, 'reason' => 'ops test']));
        $this->assertStatus(200, $rev, 'reverse');
        $list = $this->call(fn () => api_expense_transfers($pdo, self::T, 'GET', [], []));
        $this->assertSame('cancelled', $list['body']['data'][0]['status']);
    }

    public function testCustomerStatement(): void
    {
        $pdo = $this->asTenant(self::T);
        $inv = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], [
            'customer_id' => 9601, 'cash_paid' => 0, 'network_paid' => 0,
            'items' => [['type' => 'service', 'id' => 9602, 'name' => 'Ops Wash', 'quantity' => 1, 'price' => 120]],
        ]));
        $this->assertStatus(201, $inv, 'invoice');
        $invoiceId = (int) $inv['body']['data']['invoice_id'];
        $this->assertStatus(201, $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], ['action_type' => 'payment', 'invoice_id' => $invoiceId, 'amount' => 20, 'payment_method' => 'cash'])), 'payment');

        $res = $this->call(fn () => api_customer_statement($pdo, self::T, 'GET', ['id' => '9601'], []));
        $this->assertStatus(200, $res, 'statement');
        $data = $res['body']['data'];
        $this->assertSame('Ops Customer', $data['customer']['name']);
        $this->assertTrue(count($data['invoices']) >= 1, 'this invoice is listed');
        $this->assertSame(1, count($data['payments']));
        // 100 left on this invoice, plus whatever the POS test left open.
        $this->assertTrue((float) $data['customer']['total_due'] >= 100.0, 'total due includes the open balance');

        $empty = $this->call(fn () => api_customer_statement($pdo, self::T, 'GET', ['id' => '9601', 'date_from' => '2001-01-01', 'date_to' => '2001-01-31'], []));
        $this->assertSame(0, count($empty['body']['data']['invoices']));

        $this->assertStatus(404, $this->call(fn () => api_customer_statement($pdo, self::T, 'GET', ['id' => '9605'], [])), 'other tenant customer');
        $this->assertStatus(422, $this->call(fn () => api_customer_statement($pdo, self::T, 'GET', ['id' => '9601', 'date_from' => 'nope'], [])), 'bad date');
    }

    public function testPayrollReport(): void
    {
        $pdo = $this->asTenant(self::T);
        $pdo->exec("INSERT INTO employee_salary_payments (tenant_id, payroll_number, employee_id, payroll_month, period_start, period_end, base_salary_amount, commission_amount, gross_amount, advances_deducted, net_amount, actual_paid_amount, remaining_amount, paid_by, created_by)
            VALUES (96, 'OPS-PAY-1', 9603, '2026-03', '2026-03-01', '2026-03-31', 3000, 200, 3200, 500, 2700, 2700, 0, 1, 1)");

        $res = $this->call(fn () => api_payroll_report($pdo, self::T, 'GET', ['month' => '2026-03'], []));
        $this->assertStatus(200, $res, 'payroll');
        $this->assertSame(1, count($res['body']['data']));
        $row = $res['body']['data'][0];
        $this->assertSame('Ops Employee', $row['employee_name']);
        $this->assertSame('2700.00', $this->money($row['net_salary']));
        $this->assertSame('500.00', $this->money($row['advances']));

        $empty = $this->call(fn () => api_payroll_report($pdo, self::T, 'GET', ['month' => '2026-04'], []));
        $this->assertSame(0, count($empty['body']['data']));

        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_payroll_report($other, self::OTHER, 'GET', ['month' => '2026-03'], []))['body']['data']), 'isolation');

        $pdo = $this->asTenant(self::T);
        $this->assertStatus(422, $this->call(fn () => api_payroll_report($pdo, self::T, 'GET', ['month' => '2026-13'], [])), 'bad month');
    }
}
