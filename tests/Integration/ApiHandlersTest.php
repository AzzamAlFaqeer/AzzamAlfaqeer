<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../../api/master_data.php';
require_once __DIR__ . '/../../api/handlers/common.php';
require_once __DIR__ . '/../../api/handlers/customer_detail.php';
require_once __DIR__ . '/../../api/handlers/invoices.php';
require_once __DIR__ . '/../../api/handlers/purchases.php';
require_once __DIR__ . '/../../api/handlers/expenses.php';
require_once __DIR__ . '/../../api/handlers/reports.php';

/**
 * JSON API handlers driven end to end against PostgreSQL. The handlers are pure
 * functions returning ['status', 'body'], so no HTTP server is needed. Tenants 94
 * (VAT 0 for round numbers) and 95 (isolation check) with fixture ids 9101+.
 */
final class ApiHandlersTest extends TestCase
{
    private const T = 94;
    private const OTHER = 95;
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
        foreach ([self::T => 'api-a', self::OTHER => 'api-b'] as $tenant => $slug) {
            $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active') ON CONFLICT DO NOTHING")->execute([$tenant, $slug, $slug]);
            $pdo->prepare("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_type, period_value, period_name, start_date, end_date, status) VALUES (?, ?, 'monthly', ?, ?, ?, ?, 'open')")
                ->execute([$tenant, $year, $month, 'API period', date('Y-m-01'), date('Y-m-t')]);
            $pdo->prepare('INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, vat_rate) VALUES (?, ?, ?, 0)')->execute([$tenant, $slug, $slug]);
        }
        $pdo->exec("INSERT INTO customers (id, tenant_id, name, phone) VALUES (9101, 94, 'API Customer', '0500009101'), (9105, 95, 'Other Tenant Customer', '0500009105')");
        $pdo->exec("INSERT INTO services (id, tenant_id, name, price, commission_percentage) VALUES (9102, 94, 'API Wash', 200, 0)");
        $pdo->exec("INSERT INTO products (id, tenant_id, name, unit, current_stock, min_stock, avg_cost, selling_price) VALUES (9103, 94, 'API Polish', 'pcs', 100, 5, 10, 25)");
        $pdo->exec("INSERT INTO suppliers (id, tenant_id, name) VALUES (9104, 94, 'API Supplier')");
    }

    private function asTenant(int $tenantId, string $role = 'admin'): PDO
    {
        $pdo = $this->pdo();
        $_SESSION = [];
        $_SESSION['user_id'] = self::USER;
        $_SESSION['username'] = 'ci_admin';
        $_SESSION['user_role'] = $role;
        $_SESSION['full_name'] = 'CI Admin';
        tenant_assign_session(tenant_resolve_row($pdo, $tenantId));
        return $pdo;
    }

    /** Run a handler and return the response, never throwing. */
    private function call(callable $handler): array
    {
        return api_dispatch($handler);
    }

    private function assertStatus(int $expected, array $response, string $label): void
    {
        $detail = $label . ': got ' . $response['status'] . ' ' . json_encode($response['body'], JSON_UNESCAPED_UNICODE);
        $this->assertSame($expected, $response['status'], $detail);
    }

    private function money($value): string
    {
        return number_format((float) $value, 2, '.', '');
    }

    private function invoiceInput(array $overrides = []): array
    {
        return array_merge([
            'customer_id' => 9101,
            'items' => [
                ['type' => 'service', 'id' => 9102, 'name' => 'API Wash', 'quantity' => 1, 'price' => 200],
                ['type' => 'product', 'id' => 9103, 'name' => 'API Polish', 'quantity' => 2, 'price' => 50],
            ],
            'cash_paid' => 100,
            'network_paid' => 0,
        ], $overrides);
    }

    public function testInvoiceLifecycleThroughTheApi(): void
    {
        $pdo = $this->asTenant(self::T);

        $created = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], $this->invoiceInput()));
        $this->assertStatus(201, $created, 'create invoice');
        $id = (int) $created['body']['data']['invoice_id'];
        self::$state['invoice'] = $id;

        $detail = $this->call(fn () => api_invoice_detail($pdo, self::T, 'GET', ['id' => $id], []));
        $this->assertStatus(200, $detail, 'invoice detail');
        $this->assertSame('300.00', $this->money($detail['body']['data']['invoice']['total_amount']));
        $this->assertSame('200.00', $this->money($detail['body']['data']['invoice']['remaining_credit']));
        $this->assertSame(2, count($detail['body']['data']['items']));

        $list = $this->call(fn () => api_invoices($pdo, self::T, 'GET', ['search' => 'API Customer'], []));
        $this->assertStatus(200, $list, 'invoice list');
        $this->assertSame(1, $list['body']['meta']['total']);
        $this->assertSame('partial', $list['body']['data'][0]['status']);

        $filtered = $this->call(fn () => api_invoices($pdo, self::T, 'GET', ['status' => 'paid'], []));
        $this->assertSame(0, $filtered['body']['meta']['total']);

        $pay = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], ['action_type' => 'payment', 'invoice_id' => $id, 'amount' => 80, 'payment_method' => 'cash']));
        $this->assertStatus(201, $pay, 'payment');
        $this->assertSame('120.00', $this->money($pay['body']['data']['remaining_credit']));

        $detail = $this->call(fn () => api_invoice_detail($pdo, self::T, 'GET', ['id' => $id], []));
        $paymentId = (int) $detail['body']['data']['payments'][0]['id'];
        $reverse = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], ['action_type' => 'reverse_payment', 'payment_id' => $paymentId, 'reason' => 'api test']));
        $this->assertStatus(200, $reverse, 'reverse payment');
        $detail = $this->call(fn () => api_invoice_detail($pdo, self::T, 'GET', ['id' => $id], []));
        $this->assertSame('200.00', $this->money($detail['body']['data']['invoice']['remaining_credit']));

        // A fully paid invoice with no payment rows can be voided through the API.
        $second = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], $this->invoiceInput([
            'items' => [['type' => 'service', 'id' => 9102, 'name' => 'API Wash', 'quantity' => 1, 'price' => 50]],
            'cash_paid' => 50,
        ])));
        $this->assertStatus(201, $second, 'second invoice');
        $voidId = (int) $second['body']['data']['invoice_id'];
        $void = $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], ['action_type' => 'void', 'id' => $voidId, 'reason' => 'api void']));
        $this->assertStatus(200, $void, 'void invoice');
        $visible = $this->call(fn () => api_invoices($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, $visible['body']['meta']['total'], 'voided invoices are hidden by default');
        $withVoid = $this->call(fn () => api_invoices($pdo, self::T, 'GET', ['include_void' => '1'], []));
        $this->assertSame(2, $withVoid['body']['meta']['total']);
    }

    public function testInvoiceApiRejectsBadRequests(): void
    {
        $pdo = $this->asTenant(self::T);

        $this->assertStatus(422, $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], $this->invoiceInput(['discount' => 9999]))), 'discount above subtotal');
        $this->assertStatus(422, $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], $this->invoiceInput(['items' => []]))), 'empty items');
        $this->assertStatus(405, $this->call(fn () => api_invoices($pdo, self::T, 'POST', ['id' => '5'], $this->invoiceInput())), 'invoices are not edited in place');
        $this->assertStatus(400, $this->call(fn () => api_invoices($pdo, self::T, 'POST', [], ['action_type' => 'explode'])), 'unknown action');
        $this->assertStatus(422, $this->call(fn () => api_invoices($pdo, self::T, 'GET', ['status' => 'nonsense'], [])), 'bad status filter');
        $this->assertStatus(422, $this->call(fn () => api_invoices($pdo, self::T, 'GET', ['date_from' => '2026-99-99'], [])), 'bad date filter');
        $this->assertStatus(404, $this->call(fn () => api_invoice_detail($pdo, self::T, 'GET', ['id' => 99999999], [])), 'unknown invoice');
    }

    public function testApiIsTenantIsolatedAndPermissionChecked(): void
    {
        $invoiceId = self::$state['invoice'] ?? $this->fail('invoice scenario must run first');

        $pdo = $this->asTenant(self::OTHER);
        $this->assertStatus(404, $this->call(fn () => api_invoice_detail($pdo, self::OTHER, 'GET', ['id' => $invoiceId], [])), 'invoice of another tenant');
        $this->assertStatus(404, $this->call(fn () => api_customer_detail($pdo, self::OTHER, 'GET', ['id' => 9101], [])), 'customer of another tenant');
        $list = $this->call(fn () => api_invoices($pdo, self::OTHER, 'GET', [], []));
        $this->assertSame(0, $list['body']['meta']['total']);
        $this->assertStatus(422, $this->call(fn () => api_invoices($pdo, self::OTHER, 'POST', [], $this->invoiceInput())), 'invoice for a customer of another tenant');
        $this->assertStatus(409, $this->call(fn () => api_invoices($pdo, self::OTHER, 'POST', [], ['action_type' => 'void', 'id' => $invoiceId])), 'void invoice of another tenant');

        $pdo = $this->asTenant(self::T, 'unknown');
        foreach ([
            fn () => api_invoices($pdo, self::T, 'GET', [], []),
            fn () => api_purchases($pdo, self::T, 'GET', [], []),
            fn () => api_expenses($pdo, self::T, 'GET', [], []),
            fn () => api_report($pdo, self::T, 'GET', ['type' => 'trial_balance'], []),
            fn () => api_customer_detail($pdo, self::T, 'GET', ['id' => 9101], []),
        ] as $i => $call) {
            $this->assertStatus(403, $this->call($call), 'role without permissions, call ' . $i);
        }
        $this->asTenant(self::T);
    }

    public function testCustomerDetailAndVehicles(): void
    {
        $pdo = $this->asTenant(self::T);

        $add = $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['customer_id' => 9101, 'plate_number' => 'API-1', 'car_type' => 'Sedan', 'car_name' => 'Test car']));
        $this->assertStatus(201, $add, 'add car');
        $carId = (int) $add['body']['data']['id'];

        $again = $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['customer_id' => 9101, 'plate_number' => 'API-1', 'car_type' => 'SUV']));
        $this->assertStatus(200, $again, 're-adding the same plate updates it');
        $this->assertSame($carId, (int) $again['body']['data']['id']);

        $this->assertStatus(422, $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['customer_id' => 9101, 'plate_number' => '', 'car_type' => 'x'])), 'plate required');
        $this->assertStatus(404, $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['customer_id' => 9105, 'plate_number' => 'X-9', 'car_type' => 'x'])), 'car for another tenant customer');

        $detail = $this->call(fn () => api_customer_detail($pdo, self::T, 'GET', ['id' => 9101], []));
        $this->assertStatus(200, $detail, 'customer detail');
        $this->assertSame('API Customer', $detail['body']['data']['customer']['name']);
        $this->assertSame(1, count($detail['body']['data']['cars']));
        $this->assertSame('SUV', $detail['body']['data']['cars'][0]['car_type']);
        $this->assertSame(1, (int) $detail['body']['data']['totals']['invoices_count']);
        $this->assertSame('200.00', $this->money($detail['body']['data']['totals']['total_due']));

        $edit = $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['action_type' => 'edit', 'id' => $carId, 'plate_number' => 'API-2', 'car_type' => 'Truck']));
        $this->assertStatus(200, $edit, 'edit car');
        $del = $this->call(fn () => api_customer_car($pdo, self::T, 'POST', [], ['action_type' => 'delete', 'id' => $carId]));
        $this->assertStatus(200, $del, 'delete car');
        $detail = $this->call(fn () => api_customer_detail($pdo, self::T, 'GET', ['id' => 9101], []));
        $this->assertSame(0, count($detail['body']['data']['cars']));
        $this->assertStatus(404, $this->call(fn () => api_customer_detail($pdo, self::T, 'GET', ['id' => 99999999], [])), 'unknown customer');
    }

    public function testPurchaseLifecycleThroughTheApi(): void
    {
        $pdo = $this->asTenant(self::T);

        $created = $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], [
            'supplier_id' => 9104,
            'paper_invoice_number' => 'API-P-1',
            'cash_paid' => 150,
            'items' => [['product_id' => 9103, 'name' => 'API Polish', 'quantity' => 10, 'unit_cost' => 20]],
        ]));
        $this->assertStatus(201, $created, 'create purchase');
        $id = (int) $created['body']['data']['purchase_id'];

        $list = $this->call(fn () => api_purchases($pdo, self::T, 'GET', ['search' => 'API-P-1'], []));
        $this->assertStatus(200, $list, 'purchase list');
        $this->assertSame(1, count($list['body']['data']['purchases']), 'the React page reads data.purchases');
        $this->assertSame('50.00', $this->money($list['body']['data']['purchases'][0]['remaining_amount']));

        $detail = $this->call(fn () => api_purchases($pdo, self::T, 'GET', ['id' => $id], []));
        $this->assertStatus(200, $detail, 'purchase detail');
        $this->assertSame(1, count($detail['body']['data']['items']));

        $pay = $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], ['action_type' => 'payment', 'purchase_id' => $id, 'supplier_id' => 9104, 'amount' => 50, 'payment_method' => 'cash']));
        $this->assertStatus(201, $pay, 'supplier payment');
        $this->assertSame('0.00', $this->money($pay['body']['data']['remaining_amount']));
        $this->assertStatus(422, $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], ['action_type' => 'payment', 'purchase_id' => $id, 'supplier_id' => 9104, 'amount' => 1, 'payment_method' => 'cash'])), 'payment on a settled purchase');

        $this->assertStatus(422, $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], ['supplier_id' => 9104, 'items' => [['product_id' => 9103, 'quantity' => 1, 'unit_cost' => 5]]])), 'paper invoice number required');
        $this->assertStatus(405, $this->call(fn () => api_purchases($pdo, self::T, 'POST', ['id' => (string) $id], ['supplier_id' => 9104])), 'purchases are not edited in place');

        $second = $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], [
            'supplier_id' => 9104, 'paper_invoice_number' => 'API-P-2', 'cash_paid' => 10,
            'items' => [['product_id' => 9103, 'name' => 'API Polish', 'quantity' => 1, 'unit_cost' => 10]],
        ]));
        $this->assertStatus(201, $second, 'second purchase');
        $void = $this->call(fn () => api_purchases($pdo, self::T, 'POST', [], ['action_type' => 'void', 'id' => (int) $second['body']['data']['purchase_id'], 'reason' => 'api void']));
        $this->assertStatus(200, $void, 'void purchase');
        $visible = $this->call(fn () => api_purchases($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, $visible['body']['meta']['total']);
    }

    public function testExpenseLifecycleThroughTheApi(): void
    {
        $pdo = $this->asTenant(self::T);

        $kept = $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['category' => 'rent', 'amount' => 40, 'description' => 'API rent', 'expense_date' => date('Y-m-d')]));
        $this->assertStatus(201, $kept, 'create expense by category name');
        $reversed = $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['category' => 'rent', 'amount' => 75, 'description' => 'API mistake', 'expense_date' => date('Y-m-d')]));
        $this->assertStatus(201, $reversed, 'second expense');

        $categories = $pdo->prepare("SELECT COUNT(*) FROM expense_categories WHERE tenant_id = ? AND name = 'rent'");
        $categories->execute([self::T]);
        $this->assertSame(1, (int) $categories->fetchColumn(), 'the category is created once and reused');

        $list = $this->call(fn () => api_expenses($pdo, self::T, 'GET', ['search' => 'API'], []));
        $this->assertSame(2, $list['body']['meta']['total']);
        $this->assertSame('115.00', $list['body']['meta']['sum']);
        $this->assertSame('rent', $list['body']['data'][0]['category']);

        $rev = $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['action_type' => 'delete', 'id' => (int) $reversed['body']['data']['expense_id'], 'reason' => 'api reverse']));
        $this->assertStatus(200, $rev, 'reverse expense');
        $this->assertStatus(409, $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['action_type' => 'delete', 'id' => (int) $reversed['body']['data']['expense_id']])), 'reverse twice');

        $list = $this->call(fn () => api_expenses($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, $list['body']['meta']['total']);
        $this->assertSame('40.00', $list['body']['meta']['sum']);
        $all = $this->call(fn () => api_expenses($pdo, self::T, 'GET', ['include_void' => '1'], []));
        $this->assertSame(2, $all['body']['meta']['total']);

        $this->assertStatus(422, $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['category' => 'rent', 'amount' => 0])), 'zero amount');
        $this->assertStatus(422, $this->call(fn () => api_expenses($pdo, self::T, 'POST', [], ['amount' => 5])), 'category required');
        $this->assertStatus(405, $this->call(fn () => api_expenses($pdo, self::T, 'POST', ['id' => '1'], ['amount' => 5])), 'expenses are not edited in place');
    }

    public function testReportsAgreeWithTheBooks(): void
    {
        $pdo = $this->asTenant(self::T);
        $today = date('Y-m-d');
        $range = ['date_from' => date('Y-m-01'), 'date_to' => $today];

        $trial = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'trial_balance'] + $range, []));
        $this->assertStatus(200, $trial, 'trial balance');
        $this->assertTrue($trial['body']['data']['balanced'], 'trial balance debits must equal credits');
        $this->assertTrue($trial['body']['data']['total_debit'] > 0);

        $sheet = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'balance_sheet'] + $range, []));
        $this->assertStatus(200, $sheet, 'balance sheet');
        $this->assertTrue($sheet['body']['data']['balanced'], 'assets must equal liabilities plus equity');

        // Revenue 300 (invoice A; the voided invoice nets to zero), operating expense 40 (the 75 was reversed).
        $pnl = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'pnl'] + $range, []));
        $this->assertStatus(200, $pnl, 'pnl');
        $this->assertSame(300.0, $pnl['body']['data']['total_revenue']);
        $this->assertSame(200.0, $pnl['body']['data']['service_revenue']);
        $this->assertSame(100.0, $pnl['body']['data']['product_revenue']);
        $this->assertSame(40.0, $pnl['body']['data']['operating_expenses']);
        $this->assertSame(260.0, $pnl['body']['data']['net_profit']);

        $accounts = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'ledger_accounts'], []));
        $cash = null;
        foreach ($accounts['body']['data'] as $account) {
            if ($account['account_code'] === '1000') {
                $cash = $account;
            }
        }
        $this->assertNotNull($cash, 'cash account listed');

        $ledger = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'ledger', 'account_id' => $cash['id']] + $range, []));
        $this->assertStatus(200, $ledger, 'ledger');
        $cashRow = null;
        foreach ($trial['body']['data']['rows'] as $row) {
            if ($row['account_code'] === '1000') {
                $cashRow = $row;
            }
        }
        $this->assertNotNull($cashRow);
        $this->assertSame(round($cashRow['balance_debit'] - $cashRow['balance_credit'], 2), $ledger['body']['data']['closing_balance'], 'ledger closing balance equals the trial balance');

        $journal = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'journal'] + $range, []));
        $this->assertStatus(200, $journal, 'journal');
        $this->assertTrue($journal['body']['meta']['total'] > 0);
        foreach ($journal['body']['data'] as $entry) {
            $this->assertSame($this->money($entry['total_debit']), $this->money($entry['total_credit']), 'journal entry ' . $entry['id'] . ' is balanced');
            $this->assertTrue(count($entry['lines']) > 0);
        }

        $daily = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'daily'] + $range, []));
        $this->assertStatus(200, $daily, 'daily');
        $this->assertSame(1, (int) $daily['body']['data']['invoices']['invoices_count']);
        $this->assertSame('300.00', $this->money($daily['body']['data']['invoices']['total']));
        $this->assertSame('40.00', $this->money($daily['body']['data']['expenses_total']));

        $flow = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'cash_flow'] + $range, []));
        $this->assertStatus(200, $flow, 'cash flow');
        $this->assertSame(round($flow['body']['data']['total_inflow'] - $flow['body']['data']['total_outflow'], 2), $flow['body']['data']['net']);

        $credit = $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'customer_credit'], []));
        $this->assertStatus(200, $credit, 'customer credit');
        $this->assertSame('200.00', $this->money($credit['body']['data'][0]['total_due']));

        $this->assertStatus(400, $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'nope'], [])), 'unknown report');
        $this->assertStatus(422, $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'pnl', 'date_from' => '2026-13-01'], [])), 'bad date');
        $this->assertStatus(422, $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'pnl', 'date_from' => '2026-12-31', 'date_to' => '2026-01-01'], [])), 'inverted range');
        $this->assertStatus(404, $this->call(fn () => api_report($pdo, self::T, 'GET', ['type' => 'ledger', 'account_id' => 99999999], [])), 'unknown ledger account');

        $other = $this->asTenant(self::OTHER);
        $emptyPnl = $this->call(fn () => api_report($other, self::OTHER, 'GET', ['type' => 'pnl'] + $range, []));
        $this->assertSame(0.0, $emptyPnl['body']['data']['total_revenue'], 'another tenant sees none of these figures');
    }

    public function testErrorMapping(): void
    {
        $this->assertSame(404, api_error_response(new ApiHttpException(404, 'x'))['status']);
        $this->assertSame(422, api_error_response(new InvalidArgumentException('x'))['status']);
        $this->assertSame(409, api_error_response(new RuntimeException('x'))['status']);
        $response = api_error_response(new Exception('secret internal detail'));
        $this->assertSame(500, $response['status']);
        $this->assertFalse(strpos(json_encode($response['body']), 'secret') !== false, 'internal error text must not reach the client');
    }
}
