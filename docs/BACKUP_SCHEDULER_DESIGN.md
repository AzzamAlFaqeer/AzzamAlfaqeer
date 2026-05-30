# وثيقة تصميم: تمكين مسؤول المؤسسة من جدولة النسخ الاحتياطي
**الرقم:** DES-BACKUP-001
**الحالة:** تصميم أولي (Draft)
**التاريخ:** 2026-04-22

---

## 1. نظرة عامة

### 1.1 الغرض
تفعيل مسؤول كل مؤسسة (Admin) من:
- جدولة النسخ الاحتياطي التلقائي بأوقات محددة
- تنفيذ نسخ احتياطي يدوي فوري
- تخصيص عدد النسخ المحتفظ بها
- استقبال تنبيهات عند الفشل

### 1.2 نطاق التصميم
```
المكونات المتأثرة:
- includes/backup_service.php
- includes/scheduler_service.php (جديد)
- scripts/tenant_backup_cron.php (جديد)
- config/database.sql (المخطط الموحد الحالي)
- modules/settings/backup.php (تحديث)
```

### 1.3 المتطلبات الوظيفية

| المتطلب | الوصف | الأولوية |
|---------|-------|----------|
| FR-001 | جدولة يومية/أسبوعية/شهرية | عالية |
| FR-002 | تحديد وقت مخصص | عالية |
| FR-003 | تحديد يوم الأسبوع للشهري | متوسطة |
| FR-004 | تحديد يوم الشهر | متوسطة |
| FR-005 | تنفيذ يدوي فوري | عالية |
| FR-006 | عدد النسخ المحتفظ بها | متوسطة |
| FR-007 | تنبيهات البريد | منخفضة |
| FR-008 | تشفير النسخة لكل مؤسسة | عالية |

---

## 2. البنية التقنية

### 2.1 قاعدة البيانات

```sql
-- جدول جدولة النسخ الاحتياطي لكل مؤسسة
CREATE TABLE tenant_backup_schedules (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL REFERENCES tenants(id) ON DELETE CASCADE,
    is_enabled BOOLEAN NOT NULL DEFAULT TRUE,
    frequency VARCHAR(16) NOT NULL DEFAULT 'daily'
        CHECK (frequency IN ('daily', 'weekly', 'monthly')),
    time_of_day TIME NOT NULL DEFAULT '02:00',
    day_of_week SMALLINT DEFAULT 6
        CHECK (day_of_week BETWEEN 0 AND 6),
    day_of_month SMALLINT DEFAULT 1
        CHECK (day_of_month BETWEEN 1 AND 28),
    include_uploads BOOLEAN NOT NULL DEFAULT TRUE,
    retention_count INTEGER NOT NULL DEFAULT 10,
    alert_email VARCHAR(150) DEFAULT NULL,
    alert_on_failure BOOLEAN NOT NULL DEFAULT TRUE,
    encryption_key_id INTEGER DEFAULT NULL,
    last_run_at TIMESTAMP DEFAULT NULL,
    last_run_status VARCHAR(30) DEFAULT NULL,
    last_run_message VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (tenant_id)
);

-- سجل تنفيذ النسخ الاحتياطي المجدول
CREATE TABLE tenant_backup_runs (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL,
    schedule_id BIGINT REFERENCES tenant_backup_schedules(id),
    backup_type VARCHAR(16) NOT NULL DEFAULT 'scheduled',
    started_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP DEFAULT NULL,
    status VARCHAR(30) NOT NULL DEFAULT 'running',
    file_path VARCHAR(500),
    file_size BIGINT DEFAULT 0,
    checksum_sha256 CHAR(64),
    error_message TEXT,
    created_by INTEGER DEFAULT NULL,
    INDEX idx_runs_tenant_created (tenant_id, started_at DESC),
    INDEX idx_runs_status (tenant_id, status)
);

-- جدول مفاتيح التشفير لكل مؤسسة
CREATE TABLE tenant_encryption_keys (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL UNIQUE REFERENCES tenants(id),
    key_version INTEGER NOT NULL DEFAULT 1,
    algorithm VARCHAR(30) NOT NULL DEFAULT 'AES-256-GCM',
    encrypted_key BYTEA NOT NULL,
    iv BYTEA NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP DEFAULT NULL,
    is_active BOOLEAN NOT NULL DEFAULT TRUE
);
```

### 2.2 بنية الملفات

```
project/
├── includes/
│   ├── backup_service.php      (تحديث)
│   ├── scheduler_service.php   (جديد)
│   └── encryption_service.php  (جديد)
├── scripts/
│   ├── tenant_backup_cron.php  (جديد)
│   ├── encrypt_backup.php     (جديد)
│   └── cleanup_old_backups.php (جديد)
├── config/
│   └── database.sql           (المخطط الموحد الحالي)
└── storage/
    └── backups/
        └── tenant_{id}/
            ├── encrypted/     (جديد)
            └── logs/           (جديد)
```

---

## 3. تصميم الوحدات

### 3.1 وحدة جدولة النسخ الاحتياطي

```php
// includes/scheduler_service.php

class TenantBackupScheduler
{
    private PDO $pdo;
    private EncryptionService $encryption;

    public function getSchedule(int $tenantId): ?array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM tenant_backup_schedules
            WHERE tenant_id = ? AND is_enabled = TRUE
            LIMIT 1
        ");
        $stmt->execute([$tenantId]);
        return $stmt->fetch() ?: null;
    }

    public function saveSchedule(int $tenantId, array $data): void
    {
        $sql = '
            INSERT INTO tenant_backup_schedules
            (tenant_id, is_enabled, frequency, time_of_day,
             day_of_week, day_of_month, include_uploads,
             retention_count, alert_email, alert_on_failure)
            VALUES
            (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ON CONFLICT (tenant_id) DO UPDATE SET
            is_enabled = EXCLUDED.is_enabled,
            frequency = EXCLUDED.frequency,
            time_of_day = EXCLUDED.time_of_day,
            day_of_week = EXCLUDED.day_of_week,
            day_of_month = EXCLUDED.day_of_month,
            include_uploads = EXCLUDED.include_uploads,
            retention_count = EXCLUDED.retention_count,
            alert_email = EXCLUDED.alert_email,
            alert_on_failure = EXCLUDED.alert_on_failure,
            updated_at = CURRENT_TIMESTAMP
        ';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            $tenantId,
            $data['is_enabled'] ?? false,
            $data['frequency'] ?? 'daily',
            $data['time_of_day'] ?? '02:00',
            $data['day_of_week'] ?? 6,
            $data['day_of_month'] ?? 1,
            $data['include_uploads'] ?? true,
            $data['retention_count'] ?? 10,
            $data['alert_email'] ?? null,
            $data['alert_on_failure'] ?? true,
        ]);
    }

    public function shouldRunNow(array $schedule): bool
    {
        if (!($schedule['is_enabled'] ?? false)) {
            return false;
        }

        $now = new DateTimeImmutable();
        $scheduleTime = DateTimeImmutable::createFromFormat(
            'H:i',
            $schedule['time_of_day']
        );
        if (!$scheduleTime) {
            return false;
        }

        $diffMinutes = abs($now->diff($scheduleTime)->i);
        if ($diffMinutes > 5) {
            return false;
        }

        return match ($schedule['frequency']) {
            'daily' => true,
            'weekly' => (int) $now->format('w') === (int) $schedule['day_of_week'],
            'monthly' => (int) $now->format('j') === (int) $schedule['day_of_month'],
            default => false,
        };
    }

    public function runBackup(int $tenantId, int $scheduleId): array
    {
        $startTime = microtime(true);
        $runId = $this->logRunStart($tenantId, $scheduleId);

        try {
            $result = $this->executeBackup($tenantId);

            $this->logRunComplete($runId, [
                'status' => 'success',
                'file_path' => $result['file_path'],
                'file_size' => $result['file_size'],
                'checksum' => $result['checksum_sha256'],
                'duration' => microtime(true) - $startTime,
            ]);

            $this->cleanupOldBackups($tenantId, $schedule['retention_count'] ?? 10);

            return $result;
        } catch (Throwable $e) {
            $this->logRunComplete($runId, [
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration' => microtime(true) - $startTime,
            ]);

            $this->sendFailureAlert($tenantId, $e->getMessage());

            throw $e;
        }
    }

    private function executeBackup(int $tenantId): array
    {
        // تنفيذ النسخة مع عزل المؤسسة
        $_SESSION['tenant_id'] = $tenantId;

        $storageRoot = "storage/backups/tenant_{$tenantId}/encrypted";
        if (!is_dir($storageRoot)) {
            mkdir($storageRoot, 0750, true);
        }

        $fileName = sprintf(
            'backup-%d-%s.enc',
            $tenantId,
            date('Ymd-His')
        );
        $filePath = $storageRoot . DIRECTORY_SEPARATOR . $fileName;

        $manifest = $this->buildManifest($tenantId);
        $encrypted = $this->encryption->encrypt($manifest, $tenantId);

        file_put_contents($filePath, $encrypted);

        return [
            'file_path' => $filePath,
            'file_size' => filesize($filePath),
            'checksum_sha256' => hash_file('sha256', $filePath),
        ];
    }
}
```

### 3.2 وحدة التشفير

```php
// includes/encryption_service.php

class EncryptionService
{
    private PDO $pdo;
    private const ALGORITHM = 'aes-256-gcm';

    public function getOrCreateKey(int $tenantId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT * FROM tenant_encryption_keys
            WHERE tenant_id = ? AND is_active = TRUE
            LIMIT 1
        ");
        $stmt->execute([$tenantId]);
        $key = $stmt->fetch();

        if (!$key) {
            $key = $this->generateKey($tenantId);
        }

        return $key;
    }

    private function generateKey(int $tenantId): array
    {
        $key = random_bytes(32); // 256-bit
        $iv = random_bytes(16);  // GCM IV
        $salt = random_bytes(32);

        $masterKey = getenv('MASTER_ENCRYPTION_KEY');
        if (!$masterKey) {
            throw new RuntimeException('MASTER_ENCRYPTION_KEY not configured');
        }

        $encryptedKey = openssl_encrypt(
            $key,
            self::ALGORITHM,
            $masterKey,
            OPENSSL_RAW_DATA,
            $iv
        );

        $stmt = $this->pdo->prepare("
            INSERT INTO tenant_encryption_keys
            (tenant_id, encrypted_key, iv)
            VALUES (?, ?, ?)
            RETURNING *
        ");
        $stmt->execute([$tenantId, $encryptedKey, $iv]);

        return array_merge($stmt->fetch(), ['key' => $key]);
    }

    public function encrypt(array $data, int $tenantId): string
    {
        $keyData = $this->getOrCreateKey($tenantId);
        $key = $keyData['key'] ?? null;

        if (!$key) {
            $masterKey = getenv('MASTER_ENCRYPTION_KEY');
            $decrypted = openssl_decrypt(
                $keyData['encrypted_key'],
                self::ALGORITHM,
                $masterKey,
                OPENSSL_RAW_DATA,
                $keyData['iv']
            );
            $key = $decrypted;
        }

        $iv = random_bytes(16);
        $tag = '';

        $json = json_encode($data, JSON_THROW_ON_ERROR);
        $ciphertext = openssl_encrypt(
            $json,
            self::ALGORITHM,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return $iv . $tag . $ciphertext;
    }

    public function decrypt(string $encryptedData, int $tenantId): array
    {
        $keyData = $this->getOrCreateKey($tenantId);

        $masterKey = getenv('MASTER_ENCRYPTION_KEY');
        $decrypted = openssl_decrypt(
            $keyData['encrypted_key'],
            self::ALGORITHM,
            $masterKey,
            OPENSSL_RAW_DATA,
            $keyData['iv']
        );

        $iv = substr($encryptedData, 0, 16);
        $tag = substr($encryptedData, 16, 16);
        $ciphertext = substr($encryptedData, 32);

        $json = openssl_decrypt(
            $ciphertext,
            self::ALGORITHM,
            $decrypted,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        return json_decode($json, true);
    }
}
```

### 3.3 سكريبت Cron

```php
// scripts/tenant_backup_cron.php

#!/usr/bin/env php
<?php
/**
 * Tenant Backup Cron Job
 *
 * يُنفّذ كل 5 دقائق من crontab:
 * */5 * * * * php /path/to/scripts/tenant_backup_cron.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/encryption_service.php';
require_once __DIR__ . '/../includes/scheduler_service.php';

$scheduler = new TenantBackupScheduler($pdo, new EncryptionService($pdo));

// الحصول على جميع المؤسسات النشطة
$stmt = $pdo->query("
    SELECT id FROM tenants
    WHERE status = 'active'
    ORDER BY id
");

$processed = 0;
$failed = 0;

while ($tenant = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $tenantId = (int) $tenant['id'];

    try {
        $schedule = $scheduler->getSchedule($tenantId);
        if (!$schedule) {
            continue;
        }

        if (!$scheduler->shouldRunNow($schedule)) {
            continue;
        }

        // التحقق من عدم التنفيذ خلال النافذة الزمنية
        if ($scheduler->wasRecentlyRun($tenantId, $schedule)) {
            continue;
        }

        $scheduler->runBackup($tenantId, $schedule['id']);
        $processed++;

        echo date('Y-m-d H:i:s') . " [{$tenantId}] Backup completed\n";
    } catch (Throwable $e) {
        $failed++;
        error_log("Backup failed for tenant {$tenantId}: " . $e->getMessage());
        echo date('Y-m-d H:i:s') . " [{$tenantId}] Backup FAILED: " . $e->getMessage() . "\n";
    }
}

echo date('Y-m-d H:i:s') . " Summary: {$processed} processed, {$failed} failed\n";
```

---

## 4. نموذج صفحة الإعدادات

```php
// modules/settings/backup.php - القسم المضاف

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header">جدولة النسخ الاحتياطي التلقائي</div>
    <div class="card-body">
        <form method="POST" class="row g-3">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="save_schedule">

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox"
                           name="is_enabled" value="1"
                           id="scheduleEnabled"
                        <?= ($schedule['is_enabled'] ?? false) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="scheduleEnabled">
                        تفعيل النسخ الاحتياطي التلقائي
                    </label>
                </div>
            </div>

            <div class="col-md-4">
                <label class="form-label">التكرار</label>
                <select class="form-select" name="frequency">
                    <option value="daily" <?= $schedule['frequency'] === 'daily' ? 'selected' : '' ?>>
                        يومي
                    </option>
                    <option value="weekly" <?= $schedule['frequency'] === 'weekly' ? 'selected' : '' ?>>
                        أسبوعي
                    </option>
                    <option value="monthly" <?= $schedule['frequency'] === 'monthly' ? 'selected' : '' ?>>
                        شهري
                    </option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">الوقت</label>
                <input type="time" class="form-control"
                       name="time_of_day"
                       value="<?= htmlspecialchars($schedule['time_of_day'] ?? '02:00') ?>">
            </div>

            <div class="col-md-4" id="weeklyDay" style="display: none;">
                <label class="form-label">يوم الأسبوع</label>
                <select class="form-select" name="day_of_week">
                    <?php foreach ($weekDays as $d => $name): ?>
                        <option value="<?= $d ?>" <?= $schedule['day_of_week'] == $d ? 'selected' : '' ?>>
                            <?= $name ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-4" id="monthlyDay" style="display: none;">
                <label class="form-label">يوم الشهر</label>
                <input type="number" class="form-control"
                       name="day_of_month" min="1" max="28"
                       value="<?= $schedule['day_of_month'] ?? 1 ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label">عدد النسخ المحتفظ بها</label>
                <input type="number" class="form-control"
                       name="retention_count" min="1" max="100"
                       value="<?= $schedule['retention_count'] ?? 10 ?>">
                <div class="form-text">النسخ الأقدم من هذا العدد ستُحذف تلقائيًا</div>
            </div>

            <div class="col-md-6">
                <label class="form-label">بريد التنبيهات</label>
                <input type="email" class="form-control"
                       name="alert_email"
                       value="<?= htmlspecialchars($schedule['alert_email'] ?? '') ?>">
                <div class="form-text">ستُرسل التنبيهات عند فشل النسخة</div>
            </div>

            <div class="col-12">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox"
                           name="include_uploads" value="1"
                        <?= ($schedule['include_uploads'] ?? true) ? 'checked' : '' ?>>
                    <label class="form-check-label">
                        تضمين ملفات الرفع في النسخة
                    </label>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end">
                <button type="submit" class="btn btn-primary">
                    حفظ الجدولة
                </button>
            </div>
        </form>
    </div>
</div>

<!-- قسم النسخ الاحتياطي اليدوي -->
<div class="card border-0 shadow-sm">
    <div class="card-header">نسخ احتياطي يدوي فوري</div>
    <div class="card-body">
        <form method="POST">
            <?= csrf_input() ?>
            <input type="hidden" name="action" value="create_manual_backup">

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-success btn-lg">
                    إنشاء نسخة احتياطية الآن
                </button>
            </div>
        </form>
    </div>
</div>
```

---

## 5. خطوات التفعيل

### 5.1 إعداد Crontab

```bash
# /etc/cron.d/tenant-backups
SHELL=/bin/bash
PATH=/usr/local/bin:/usr/bin:/bin
MAILTO=admin@example.com

# تنفيذ كل 5 دقائق للتحقق من جدولة النسخ الاحتياطي
*/5 * * * * www-data php /var/www/car_detailing_system/scripts/tenant_backup_cron.php >> /var/log/tenant_backups.log 2>&1
```

### 5.2 إعداد متغير التشفير الرئيسي

```bash
# في .env أو crontab
MASTER_ENCRYPTION_KEY=your-secure-256-bit-key-here
```

### 5.3 تنفيذ الترحيل

```bash
php scripts/apply_migrations.php --file=config/migration_backup_scheduler.sql
```

---

## 6. اختبارات الجودة

| الاختبار | الوصف | النتيجة المتوقعة |
|---------|-------|------------------|
| T-001 | جدولة يومية في الوقت المحدد | تنفيذ ناجح |
| T-002 | جدولة أسبوعية في اليوم الصحيح | عدم التنفيذ في أيام أخرى |
| T-003 | جدولة شهرية في اليوم الصحيح | عدم التنفيذ في أيام أخرى |
| T-004 | تنفيذ يدوي فوري | إنشاء نسخة بدون انتظار |
| T-005 | تشفير النسخة لكل مؤسسة | ملفات مشفرة مختلفة |
| T-006 | حذف النسخ القديمة | الاحتفاظ بعدد النسخ المحدد |
| T-007 | إرسال تنبيه عند الفشل | وصول بريد إلكتروني |
| T-008 | عزل البيانات بين المؤسسات | عدم الوصول لبيانات مؤسسة أخرى |

---

## 7. سجل التغييرات

| التاريخ | الإصدار | التغيير |
|---------|---------|---------|
| 2026-04-22 | 1.0 | إنشاء الوثيقة الأولية |

---

**اعتمدها:** _____________
**التاريخ:** _____________
