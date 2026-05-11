# وثيقة تصميم: تمكين مسؤول المؤسسة من جدولة النسخ الاحتياطي

**الغرض:** توثيق آلية تمكين مسؤول كل مؤسسة (Admin) من جدولة النسخ الاحتياطي التلقائي واليدوي مع ضمان العزل التام.
**التاريخ:** 2026-04-22

---

## 1. نظرة عامة

### 1.1 المتطلبات

1. **النسخ الاحتياطي التلقائي (Scheduled Backup)**
   -_supported: يومي، أسبوعي، شهري
   - Time-based: وقت محدد (مثل: 02:00 صباحاً)
   - Per-tenant: كل مؤسسة تحدد إعداداتها الخاصة

2. **النسخ الاحتياطي اليدوي (Manual Backup)**
   - فوري: ينفذ فوراً عند الطلب
   - مع خيار تضمين الملفات المرفوعة

3. **العزل التام (Full Isolation)**
   - إعدادات كل مؤسسة منفصلة تماماً
   - لا يؤثر تفعيل/إلغاء مؤسسة على الأخرى
   - لا يمكن لمؤسسة الوصول لنسخ مؤسسة أخرى

---

## 2. بنية البيانات

### 2.1 جدول إعدادات النسخ الاحتياطي

```sql
-- موجود في institution_settings
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS tenant_id INTEGER NOT NULL DEFAULT 1;

ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_schedule_enabled SMALLINT NOT NULL DEFAULT 0;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_frequency VARCHAR(16) NOT NULL DEFAULT 'daily';
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_time CHAR(5) NOT NULL DEFAULT '02:00';
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_day_of_week SMALLINT NOT NULL DEFAULT 6;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_day_of_month SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_include_uploads SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_retention_count INTEGER NOT NULL DEFAULT 10;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_alert_enabled SMALLINT NOT NULL DEFAULT 1;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS backup_alert_hours INTEGER NOT NULL DEFAULT 30;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS last_backup_at TIMESTAMP;
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS last_backup_status VARCHAR(30);
ALTER TABLE institution_settings ADD COLUMN IF NOT EXISTS last_backup_message VARCHAR(255);
```

### 2.2 جدول سجل النسخ الاحتياطي

```sql
CREATE TABLE IF NOT EXISTS system_backups (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER DEFAULT NULL,
    backup_name VARCHAR(255) NOT NULL,
    backup_type VARCHAR(16) NOT NULL DEFAULT 'manual',
    file_path VARCHAR(255) NOT NULL,
    file_size BIGINT NOT NULL DEFAULT 0,
    checksum_sha1 CHAR(40),
    includes_uploads SMALLINT NOT NULL DEFAULT 1,
    status VARCHAR(30) NOT NULL DEFAULT 'ready',
    notes VARCHAR(255),
    created_by INTEGER,
    restored_by INTEGER,
    restored_at TIMESTAMP,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_system_backups_tenant ON system_backups (tenant_id);
```

---

## 3. واجهة المسؤول (Admin UI)

### 3.1 نموذج إعدادات النسخ الاحتياطي

```
┌─────────────────────────────────────────────────────────────┐
│ إعدادات النسخ الاحتياطي التلقائي                      │
├─────────────────────────────────────────────────────────────┤
│ ☑ تفعيل النسخ الاحتياطي التلقائي                  │
│                                                     │
│ التكرار: [يومي ▼]                               │
│ الوقت:  [02:00]                                │
│                                                     │
│ ┌─ أسبوعي ─────────────────────────────────┐       │
│ │ يوم الأسبوع: [الجمعة ▼]                │       │
│ └──────────────────────────────────────────┘       │
│                                                     │
│ ☑ تضمين مجلد الملفات المرفوعة                   │
│                                                     │
│ عدد النسخ المحتفظ بها: [10]                      │
│                                                     │
│ ☑ تفعيل تنبيه التأخر                             │
│ مهلة التنبيه: [30] ساعة                          │
│                                                     │
│                              [حفظ الإعدادات]       │
└─────────────────────────────────────────────────────┘
```

### 3.2 نموذج النسخ الاحتياطي اليدوي

```
┌─────────────────────────────────────────────────────────────┐
│ تنفيذ يدوي سريع                                    │
├─────────────────────────────────────────────────────────────┤
│ مسار الحفظ: [storage/backups/tenant_1/      ]       │
│                                                     │
│ ☑ تضمين الملفات المرفوعة                        │
│                                                     │
│                    [إنشاء نسخة احتياطية الآن]       │
└─────────────────────────────────────────────────────┘
```

### 3.3 جدول النسخ الاحتياطية المحفوظة

```
┌─────────────────────────────────────────────────────────────┐
│ سجل النسخ الاحتياطية                               │
├─────────────────────────────────────────────────────────────┤
│ الاسم    │ النوع │ الحجم │ الحالة │ الإنشاء    │ إجراءات │
├──────────┼────────┼────────┼─────────┼───────────┼─────────┤
│ backup-1 │ يدوي  │ 2.3MB │ ready   │ 2026-04-22│[تنزيل]  │
│ backup-2 │ تلقائي│ 2.1MB │ ready   │ 2026-04-21│[استعادة]│
│ backup-3 │ يدوي  │ 2.4MB │ failed  │ 2026-04-20│[حذف]    │
└─────────────────────────────────────────────────────────────┘
```

---

## 4. دوال النسخ الاحتياطي

### 4.1 الحصول على الإعدادات

```php
function get_backup_settings(PDO $pdo): array
{
    // يعيد إعدادات النسخ الاحتياطي للمؤسسة الحالية فقط
    $sql = 'SELECT * FROM institution_settings WHERE tenant_id = ?';
    // ...
}
```

### 4.2 حفظ الإعدادات

```php
function save_backup_settings(PDO $pdo, array $input, int $userId): void
{
    // تحفظ إعدادات المؤسسة الحالية فقط
    $sql = 'UPDATE institution_settings SET ... WHERE tenant_id = ?';
    // ...
}
```

### 4.3 إنشاء نسخة احتياطية يدوية

```php
function create_system_backup(PDO $pdo, array $options): array
{
    $targetPath = backup_storage_root() . '/backup-' . backup_current_tenant_id() . '-' . date('Ymd-His') . '.zip';
    // إنشاء archive...
    // حفظ السجل...
}
```

### 4.4 تنفيذ Cron للنسخ التلقائي

```php
// scripts/run_scheduled_backups.php
function run_scheduled_backup_for_all_tenants(PDO $pdo): array
{
    $results = [];
    $stmt = $pdo->query('SELECT id FROM tenants WHERE status = active');
    while ($row = $stmt->fetch()) {
        $tenantId = (int) $row['id'];
        // محاكاة session للمؤسسة
        $_SESSION['tenant_id'] = $tenantId;
        // التحقق من تفعيل الجدولة
        $settings = get_backup_settings($pdo);
        if ((int) $settings['backup_schedule_enabled'] !== 1) {
            continue;
        }
        // التحقق من الوقت
        if (!is_scheduled_backup_due($settings)) {
            continue;
        }
        // تنفيذ النسخة
        $result = create_system_backup($pdo, ['type' => 'auto']);
        $results[$tenantId] = $result;
    }
    return $results;
}

function is_scheduled_backup_due(array $settings): bool
{
    $now = new DateTime();
    $scheduleTime = DateTime::createFromFormat('H:i', $settings['backup_time']);

    if ($settings['backup_frequency'] === 'daily') {
        return $now->format('H:i') === $scheduleTime->format('H:i');
    }

    if ($settings['backup_frequency'] === 'weekly') {
        $dayOfWeek = (int) $settings['backup_day_of_week'];
        $currentDay = (int) $now->format('w');
        return $currentDay === $dayOfWeek && $now->format('H:i') === $scheduleTime->format('H:i');
    }

    if ($settings['backup_frequency'] === 'monthly') {
        $dayOfMonth = (int) $settings['backup_day_of_month'];
        $currentDay = (int) $now->format('j');
        return $currentDay === $dayOfMonth && $now->format('H:i') === $scheduleTime->format('H:i');
    }

    return false;
}
```

---

## 5. ضمان العزل

### 5.1 على مستوى الملفات

```php
function backup_storage_root(): string
{
    // لكل مؤسسة مسار منفصل
    return 'storage/backups/tenant_' . backup_current_tenant_id();
}
```

### 5.2 على مستوى قاعدة البيانات

```php
function list_system_backups(PDO $pdo, int $limit = 100): array
{
    // فلترة حسب tenant_id فقط
    $sql = 'SELECT * FROM system_backups WHERE tenant_id = ?';
    // ...
}

function get_backup_by_id(PDO $pdo, int $id): ?array
{
    // التحقق من ownership
    $sql = 'SELECT * FROM system_backups WHERE id = ? AND tenant_id = ?';
    // ...
}

function delete_backup_record(PDO $pdo, int $id): void
{
    // حذف مقيد بـ tenant_id
    $sql = 'DELETE FROM system_backups WHERE id = ? AND tenant_id = ?';
    // ...
}
```

### 5.3 على مستوى الجلسة

```php
function current_tenant_id(): int
{
    // tenant_id من الجلسة
    return (int) ($_SESSION['tenant_id'] ?? 1);
}
```

---

## 6. سير العمل

### 6.1 النسخ الاحتياطي اليدوي

```
مسؤول المؤسسة
     │
     ▼
[صفحة الإعدادات]
     │
     ▼
[اختيار "إنشاء نسخة احتياطية الآن"]
     │
     ▼
[فحص CSRF Token]
     │
     ▼
[تحديد tenant_id من الجلسة]
     │
     ▼
[إنشاء archive في مجلد tenant_xx]
     │
     ▼
[حفظ سجل في system_backups]
     │
     ▼
[عرض رسالة النجاح]
```

### 6.2 النسخ الاحتياطي التلقائي (Cron)

```
system() cron (كل ساعة)
     │
     ▼
[تشغيل run_scheduled_backups.php]
     │
     ▼
[لل كل مؤسسة نشطة]
     │
     ├───┬──────────────────┐
     ▼   ▼                ▼
  [تعديل  ] [إلغاء] [عدم تفعيل]
  tenant_id         continue
  في session
     │
     ▼
[التحقق من الوقت واليوم]
     │
     ▼
[إنشاء archive]
     │
     ▼
[تسجيل last_backup_at]
     │
     ▼
[ارسال تنبيه إذا فشل]
```

---

## 7. تنفيذ Cron

### 7.1 الأمر (crontab)

```bash
# تشغيل فحص النسخ الاحتياطية كل ساعة
0 * * * * /usr/bin/php /var/www/car_detailing_system/scripts/run_scheduled_backups.php >> /var/log/backup_cron.log 2>&1
```

### 7.2 السكربت

```php
// scripts/run_scheduled_backups.php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/backup_service.php';

try {
    $results = run_scheduled_backup_for_all_tenants($pdo);
    echo json_encode([
        'success' => true,
        'tenants_processed' => count($results),
        'results' => $results,
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    error_log('Scheduled backup failed: ' . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
    ]);
}
```

---

## 8. التنبيهات

### 8.1 تنبيه التأخر

```php
function check_backup_alerts(PDO $pdo): array
{
    $alerts = [];
    $stmt = $pdo->query('SELECT id, tenant_id FROM tenants WHERE status = active');

    while ($tenant = $stmt->fetch()) {
        $tenantId = (int) $tenant['id'];
        $_SESSION['tenant_id'] = $tenantId;

        $settings = get_backup_settings($pdo);
        if ((int) $settings['backup_alert_enabled'] !== 1) {
            continue;
        }

        $lastBackup = $settings['last_backup_at'] ?? null;
        if (!$lastBackup) {
            $alerts[] = [
                'tenant_id' => $tenantId,
                'type' => 'no_backup',
                'message' => 'لا توجد نسخة احتياطية منذ البداية',
            ];
            continue;
        }

        $hoursSince = (time() - strtotime($lastBackup)) / 3600;
        if ($hoursSince > (int) $settings['backup_alert_hours']) {
            $alerts[] = [
                'tenant_id' => $tenantId,
                'type' => 'stale_backup',
                'hours' => $hoursSince,
                'message' => 'آخر نسخة قبل ' . round($hoursSince) . ' ساعة',
            ];
        }
    }

    return $alerts;
}
```

---

## 9. ملخص التنفيذ

| المكون | الملف | الحالة |
|--------|-------|--------|
| الإعدادات | `institution_settings` | ✅ موجود |
| السجل | `system_backups` | ✅ موجود |
| الدوال | `includes/backup_service.php` | ✅ موجود |
| الواجهة | `modules/settings/backup.php` | ✅ موجود |
| Cron | `scripts/run_scheduled_backups.php` | 🔧 يحتاج إضافة |
| التنبيهات | `scripts/check_backup_alerts.php` | 🔧 يحتاج إضافة |
| التشفير | `includes/backup_crypto.php` | 🔧 يحتاج إضافة |