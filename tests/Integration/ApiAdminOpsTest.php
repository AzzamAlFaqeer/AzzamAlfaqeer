<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../../api/handlers/common.php';
require_once __DIR__ . '/../../api/handlers/hr_finance.php';
require_once __DIR__ . '/../../api/handlers/admin_ops.php';
require_once __DIR__ . '/../../includes/fixed_assets.php';

/**
 * Departments, users and fixed assets through the API handlers. Tenants 100 (main) and
 * 101 (isolation), fixture ids 10001+.
 */
final class ApiAdminOpsTest extends TestCase
{
    private const T = 100;
    private const OTHER = 101;

    private static bool $ready = false;

    private function pdo(): PDO
    {
        $pdo = getTestDbConnection();
        if (!self::$ready) {
            self::$ready = true;
            $month = (int) date('n');
            $year = (int) date('Y');
            foreach ([self::T => 'adm-a', self::OTHER => 'adm-b'] as $tenant => $slug) {
                $pdo->prepare("INSERT INTO tenants (id, name, slug, status) VALUES (?, ?, ?, 'active') ON CONFLICT DO NOTHING")->execute([$tenant, $slug, $slug]);
                $pdo->prepare("INSERT INTO accounting_periods (tenant_id, fiscal_year, period_type, period_value, period_name, start_date, end_date, status) VALUES (?, ?, 'monthly', ?, ?, ?, ?, 'open')")
                    ->execute([$tenant, $year, $month, 'Admin period', date('Y-m-01'), date('Y-m-t')]);
                $pdo->prepare('INSERT INTO institution_settings (tenant_id, shop_name_ar, shop_name_en, vat_rate) VALUES (?, ?, ?, 0)')->execute([$tenant, $slug, $slug]);
            }
            // The CI seed inserts users with explicit ids, which leaves the id sequence behind.
            $pdo->exec("SELECT setval(pg_get_serial_sequence('users', 'id'), GREATEST((SELECT COALESCE(MAX(id), 1) FROM users), 1))");
            $pdo->exec("INSERT INTO employees (id, tenant_id, name, phone, salary_type, base_salary) VALUES (10003, 100, 'Admin Employee', '0500010003', 'fixed', 1000)");
            $pdo->exec("INSERT INTO fixed_asset_categories (id, tenant_id, name, useful_life_months, depreciation_method, account_code, accumulated_depreciation_account_code, depreciation_expense_account_code) VALUES (10004, 100, 'Equipment', 60, 'straight_line', '1500', '1200-AD', '5200')");
        }
        return $pdo;
    }

    private function asTenant(int $tenantId, string $role = 'admin', int $userId = 1): PDO
    {
        $pdo = $this->pdo();
        $_SESSION = [];
        $_SESSION['user_id'] = $userId;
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

    public function testDepartments(): void
    {
        $pdo = $this->asTenant(self::T);
        $add = $this->call(fn () => api_departments($pdo, self::T, 'POST', [], ['action_type' => 'add', 'name' => 'Detailing', 'name_en' => 'Detailing', 'is_active' => 1]));
        $this->assertStatus(201, $add, 'add');
        $id = (int) $add['body']['data']['id'];
        $this->assertStatus(422, $this->call(fn () => api_departments($pdo, self::T, 'POST', [], ['action_type' => 'add', 'name' => ' '])), 'name required');
        $this->assertStatus(200, $this->call(fn () => api_departments($pdo, self::T, 'POST', [], ['action_type' => 'edit', 'id' => $id, 'name' => 'Detailing Pro', 'is_active' => 1])), 'edit');

        $list = $this->call(fn () => api_departments($pdo, self::T, 'GET', [], []));
        $this->assertSame('Detailing Pro', $list['body']['data'][0]['name']);

        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_departments($other, self::OTHER, 'GET', [], []))['body']['data']), 'isolation');
        $this->assertStatus(404, $this->call(fn () => api_departments($other, self::OTHER, 'POST', [], ['action_type' => 'delete', 'id' => $id])), 'cannot archive another tenant department');

        $pdo = $this->asTenant(self::T);
        $this->assertStatus(200, $this->call(fn () => api_departments($pdo, self::T, 'POST', [], ['action_type' => 'delete', 'id' => $id])), 'archive');
        $list = $this->call(fn () => api_departments($pdo, self::T, 'GET', [], []));
        $this->assertSame(0, (int) $list['body']['data'][0]['is_active']);

        $pdo = $this->asTenant(self::T, 'unknown');
        $this->assertStatus(403, $this->call(fn () => api_departments($pdo, self::T, 'GET', [], [])), 'permission');
    }

    public function testUsersAndPermissions(): void
    {
        $pdo = $this->asTenant(self::T);
        $add = $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'add', 'username' => 'adm_user', 'full_name' => 'Admin Test User', 'password' => 'Synthetic-Pass-1', 'role' => 'accountant', 'linked_employee_id' => 10003]));
        $this->assertStatus(201, $add, 'add user');
        $id = (int) $add['body']['data']['id'];

        $stored = $pdo->prepare('SELECT password, role, tenant_id FROM users WHERE id = ?');
        $stored->execute([$id]);
        $row = $stored->fetch(PDO::FETCH_ASSOC);
        $this->assertTrue(password_verify('Synthetic-Pass-1', $row['password']), 'password is stored hashed');
        $this->assertSame(100, (int) $row['tenant_id']);

        $this->assertStatus(409, $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'add', 'username' => 'adm_user', 'full_name' => 'Dup', 'password' => 'Synthetic-Pass-1'])), 'duplicate username');
        $this->assertStatus(422, $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'add', 'username' => 'adm_short', 'full_name' => 'Short', 'password' => 'short'])), 'short password');
        $this->assertStatus(422, $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'add', 'username' => 'adm_root', 'full_name' => 'Root', 'password' => 'Synthetic-Pass-1', 'role' => 'super_admin'])), 'cannot create a platform admin');
        $this->assertStatus(422, $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'add', 'username' => 'adm_emp', 'full_name' => 'Emp', 'password' => 'Synthetic-Pass-1', 'employee_id' => 1])), 'employee of another tenant');

        $this->assertStatus(200, $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'edit', 'id' => $id, 'username' => 'adm_user', 'full_name' => 'Renamed User', 'role' => 'employee', 'is_active' => 1])), 'edit');
        $list = $this->call(fn () => api_users($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, count($list['body']['data']['users']));
        $this->assertSame('Renamed User', $list['body']['data']['users'][0]['full_name']);
        $this->assertSame(1, count($list['body']['data']['employees']));

        $save = $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'save_permissions', 'user_id' => $id, 'permissions' => ['invoices', 'reports', 'not_a_module']]));
        $this->assertStatus(200, $save, 'save permissions');
        $perms = $this->call(fn () => api_users($pdo, self::T, 'GET', ['type' => 'permissions', 'user_id' => (string) $id], []));
        $this->assertSame(['invoices', 'reports'], $perms['body']['data']['permissions']);

        $toggle = $this->call(fn () => api_users($pdo, self::T, 'POST', [], ['action_type' => 'toggle_active', 'id' => $id]));
        $this->assertStatus(200, $toggle, 'toggle');
        $this->assertSame(0, (int) $toggle['body']['data']['is_active']);

        // Nobody can lock themselves out.
        $self = $this->asTenant(self::T, 'admin', $id);
        $this->assertStatus(409, $this->call(fn () => api_users($self, self::T, 'POST', [], ['action_type' => 'toggle_active', 'id' => $id])), 'self deactivation');

        // Other tenants and non-admin roles are shut out.
        $other = $this->asTenant(self::OTHER);
        $this->assertStatus(404, $this->call(fn () => api_users($other, self::OTHER, 'POST', [], ['action_type' => 'toggle_active', 'id' => $id])), 'cross-tenant user');
        $this->assertSame(0, count($this->call(fn () => api_users($other, self::OTHER, 'GET', [], []))['body']['data']['users']), 'isolation');
        $acct = $this->asTenant(self::T, 'accountant');
        $this->assertStatus(403, $this->call(fn () => api_users($acct, self::T, 'GET', [], [])), 'accountant is not admin');
    }

    public function testFixedAssetLifecycle(): void
    {
        $pdo = $this->asTenant(self::T);
        $add = $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], [
            'action_type' => 'add', 'asset_name' => 'Pressure Washer', 'asset_type' => 'equipment', 'category_id' => 10004,
            'purchase_date' => date('Y-m-01'), 'purchase_cost' => 6000, 'salvage_value' => 0, 'useful_life_months' => 60,
            'depreciation_method' => 'straight_line', 'custodian_id' => 10003,
        ]));
        $this->assertStatus(201, $add, 'add asset');
        $id = (int) $add['body']['data']['id'];
        $this->assertSame('FA-0001', $add['body']['data']['asset_code']);

        $this->assertStatus(422, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'add', 'asset_name' => 'X', 'asset_type' => 'y', 'category_id' => 99999, 'purchase_date' => date('Y-m-d')])), 'unknown category');
        $this->assertStatus(422, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'add', 'asset_name' => 'X', 'asset_type' => 'y', 'category_id' => 10004, 'purchase_date' => date('Y-m-d'), 'purchase_cost' => 100, 'salvage_value' => 200])), 'salvage above cost');

        $dep = $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'depreciate', 'id' => $id, 'month' => date('Y-m')]));
        $this->assertStatus(201, $dep, 'depreciate');
        $this->assertSame('100.00', $this->money($dep['body']['data']['depreciation_amount']));
        $this->assertSame('5900.00', $this->money($dep['body']['data']['net_book_value']));
        $this->assertStatus(409, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'depreciate', 'id' => $id, 'month' => date('Y-m')])), 'same month twice');

        $this->assertStatus(409, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], [
            'action_type' => 'edit', 'id' => $id, 'asset_name' => 'Pressure Washer', 'asset_type' => 'equipment', 'category_id' => 10004,
            'purchase_date' => date('Y-m-01'), 'purchase_cost' => 9000,
        ])), 'cost is frozen after depreciation');
        $this->assertStatus(200, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], [
            'action_type' => 'edit', 'id' => $id, 'asset_name' => 'Pressure Washer 2', 'asset_type' => 'equipment', 'category_id' => 10004,
            'purchase_date' => date('Y-m-01'), 'purchase_cost' => 6000, 'location' => 'Bay 2',
        ])), 'rename');

        $list = $this->call(fn () => api_fixed_assets($pdo, self::T, 'GET', [], []));
        $this->assertSame(1, count($list['body']['data']['assets']));
        $this->assertSame('Pressure Washer 2', $list['body']['data']['assets'][0]['asset_name']);
        $this->assertSame('5900.00', $this->money($list['body']['data']['assets'][0]['net_book_value']));
        $this->assertSame(1, count($list['body']['data']['categories']));

        $entry = $pdo->prepare("SELECT COUNT(*) FROM journal_entries WHERE tenant_id = 100 AND reference_type = 'depreciation' AND reference_id = ?");
        $entry->execute([$id]);
        $this->assertSame(1, (int) $entry->fetchColumn(), 'depreciation posted one journal entry');

        $this->assertStatus(200, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'dispose', 'id' => $id, 'reason' => 'sold'])), 'dispose');
        $this->assertStatus(409, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'dispose', 'id' => $id])), 'dispose twice');
        $this->assertStatus(409, $this->call(fn () => api_fixed_assets($pdo, self::T, 'POST', [], ['action_type' => 'depreciate', 'id' => $id, 'month' => date('Y-m', strtotime('first day of next month'))])), 'no depreciation after disposal');

        $other = $this->asTenant(self::OTHER);
        $this->assertSame(0, count($this->call(fn () => api_fixed_assets($other, self::OTHER, 'GET', [], []))['body']['data']['assets']), 'isolation');
        $this->assertStatus(404, $this->call(fn () => api_fixed_assets($other, self::OTHER, 'POST', [], ['action_type' => 'dispose', 'id' => $id])), 'cross-tenant');
    }
}
