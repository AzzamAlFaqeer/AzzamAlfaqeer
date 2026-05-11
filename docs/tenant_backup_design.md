# وثيقة تصميم: نظام النسخ الاحتياطي المجدول واليدوي

## نظرة عامة

تهدف هذه الوثيقة إلى تمكين مسؤول كل مؤسسة (Tenant Admin) من:
1. تحديد وقت محدد لتنفيذ نسخة احتياطية تلقائية
2. تنفيذ نسخة احتياطية يدوية في أي وقت
3. عرض سجل النسخ الاحتياطية لمؤسسته فقط

---

## 1. البنية الحالية (كما هو)

### 1.1 قاعدة البيانات

```sql
-- جدول إعدادات النسخ الاحتياطي لكل مؤسسة
CREATE TABLE institution_settings (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL,
    
    -- الإعدادات المجدولة
    backup_schedule_enabled SMALLINT DEFAULT 0,    -- 0 أو 1
    backup_frequency VARCHAR(16) DEFAULT 'daily',  -- daily, weekly, monthly
    backup_time VARCHAR(5) DEFAULT '02:00',        -- HH:MM
    backup_day_of_week SMALLINT DEFAULT 6,          -- 0-6 (الأحد-السبت)
    backup_day_of_month SMALLINT DEFAULT 1,         -- 1-28
    
    -- إعدادات أخرى
    backup_include_uploads SMALLINT DEFAULT 1,
    backup_retention_count INTEGER DEFAULT 10,
    backup_alert_enabled SMALLINT DEFAULT 1,
    backup_alert_hours INTEGER DEFAULT 30,
    
    -- الحالة
    last_backup_at TIMESTAMP,
    last_backup_status VARCHAR(30),
    last_backup_message VARCHAR(255)
);

-- جدول سجل النسخ الاحتياطية
CREATE TABLE system_backups (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER NOT NULL,
    backup_name VARCHAR(255) NOT NULL,
    backup_type VARCHAR(16) NOT NULL DEFAULT 'manual',  -- 'manual' أو 'auto'
    file_path VARCHAR(255) NOT NULL,
    file_size BIGINT DEFAULT 0,
    checksum_sha1 CHAR(40),
    includes_uploads SMALLINT DEFAULT 1,
    status VARCHAR(30) DEFAULT 'ready',
    notes VARCHAR(255),
    created_by INTEGER,
    restored_by INTEGER,
    restored_at TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### 1.2 المجلدات

```
storage/backups/
└── tenant_{tenant_id}/
    ├── backup-1-20260422-020000.zip
    └── backup-1-20260423-020000.zip
```

---

## 2. الإضافة المطلوبة: Cron Handler

### 2.1 ملف المعالج

**المسار:** `scripts/run_scheduled_backups.php`

```php
<?php
/**
 * Scheduled Backup Runner
 * 
 * يُنفذ عبر Cron Job:
 * 0 * * * * php /path/to/scripts/run_scheduled_backups.php
 * 
 * أو كل 15 دقيقة:
 * */15 * * * * php /path/to/scripts/run_scheduled_backups.php
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/tenant.php';
require_once __DIR__ . '/../includes/backup_service.php';

function run_scheduled_backup_for_tenant(PDO $pdo, int $tenantId): array
{
    $_SESSION['tenant_id'] = $tenantId;
    
    $settings = get_backup_settings($pdo);
    
    if ((int) $settings['backup_schedule_enabled'] !== 1) {
        return ['skipped' => true, 'reason' => 'schedule_disabled'];
    }
    
    $now = new DateTime('now', new DateTimeZone('UTC'));
    $currentTime = $now->format('H:i');
    $currentDayOfWeek = (int) $now->format('w');
    $currentDayOfMonth = (int) $now->format('j');
    
    $targetTime = $settings['backup_time'];
    $frequency = $settings['backup_frequency'];
    
    if ($currentTime !== $targetTime) {
        return ['skipped' => true, 'reason' => 'not_scheduled_time'];
    }
    
    $shouldRun = false;
    switch ($frequency) {
        case 'daily':
            $shouldRun = true;
            break;
        case 'weekly':
            $shouldRun = ((int) $settings['backup_day_of_week'] === $currentDayOfWeek);
            break;
        case 'monthly':
            $shouldRun = ((int) $settings['backup_day_of_month'] === $currentDayOfMonth);
            break;
    }
    
    if (!$shouldRun) {
        return ['skipped' => true, 'reason' => 'not_scheduled_day'];
    }
    
    $lastBackup = $settings['last_backup_at'];
    if ($lastBackup) {
        $lastBackupDate = new DateTime($lastBackup, new DateTimeZone('UTC'));
        $hoursSinceLastBackup = ($now->getTimestamp() - $lastBackupDate->getTimestamp()) / 3600;
        if ($hoursSinceLastBackup < 23) {
            return ['skipped' => true, 'reason' => 'backup_already_today'];
        }
    }
    
    try {
        $result = create_system_backup($pdo, [
            'type' => 'auto',
            'created_by' => 0,  -- النظام
            'include_uploads' => !empty($settings['backup_include_uploads']),
            'notes' => 'نسخة احتياطية مجدولة تلقائية',
        ]);
        
        apply_retention_policy($pdo, $tenantId, (int) $settings['backup_retention_count']);
        
        return ['success' => true, 'result' => $result];
    } catch (Throwable $e) {
        write_backup_status($pdo, 'failed', $e->getMessage());
        return ['success' => false, 'error' => $e->-getMessage()];
    }
}

function apply_retention_policy(PDO $pdo, int $tenantId, int $retentionCount): void
{
    $backups = list_system_backups($pdo, 1000);
    $tenantBackups = array_filter($backups, fn($b) => (int) $b['tenant_id'] === $tenantId);
    
    usort($tenantBackups, fn($a, $b) => 
        strtotime($b['created_at']) - strtotime($a['created_at'])
    );
    
    $toDelete = array_slice($tenantBackups, $retentionCount);
    foreach ($toDelete as $backup) {
        try {
            delete_backup_record($pdo, (int) $backup['id']);
        } catch (Throwable $e) {
            // تجاهل أخطاء الحذف
        }
    }
}

// التنفيذ
if (php_sapi_name() === 'cli') {
    $stmt = $pdo->query("SELECT DISTINCT tenant_id FROM institution_settings WHERE backup_schedule_enabled = 1");
    $tenants = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $results = [];
    foreach ($tenants as $tenantId) {
        $results[$tenantId] = run_scheduled_backup_for_tenant($pdo, (int) $tenantId);
    }
    
    echo json_encode($results, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
}
```

### 2.2 إعداد Cron Job (تعليمات للتشغيل)

```bash
# Option 1: كل ساعة في تمام الساعة 0
0 * * * * cd /var/www/car_detailing_system && php scripts/run_scheduled_backups.php >> /var/log/backup_cron.log 2>&1

# Option 2: كل 15 دقيقة (موصى به للتأكد من التنفيذ)
*/15 * * * * cd /var/www/car_detailing_system && php scripts/run_scheduled_backups.php >> /var/log/backup_cron.log 2>&1
```

---

## 3. واجهة المستخدم (موجود بالفعل)

### 3.1 صفحة الإعدادات
- ✅ تفعيل/تعطيل النسخ التلقائي
- ✅ تحديد التكرار (يومي/أسبوعي/شهري)
- ✅ تحديد الوقت ( الافتراضي: 02:00 )
- ✅ تحديد اليوم للأسبوعي/الشهري
- ✅ تضمين الملفات المرفوعة
- ✅ عدد النسخ المحتفظ بها

### 3.2 النسخ اليدوي
- ✅ زر "إنشاء نسخة احتياطية الآن"
- ✅ تحديد مسار الحفظ (اختياري)
- ✅ تضمين الملفات المرفوعة

---

## 4. ضمانات الأمان

### 4.1 التحقق من tenant_id

```php
function get_backup_by_id(PDO $pdo, int $id): ?array
{
    // موجود بالفعل - يضمن أن كل مؤسسة ترى نسخها فقط
    $sql = 'SELECT * FROM system_backups WHERE id = ?';
    $params = [$id];
    if (backup_table_has_tenant($pdo, 'system_backups')) {
        $sql .= ' AND (tenant_id = ? OR tenant_id IS NULL)';
        $params[] = backup_current_tenant_id();  // ← العزل
    }
}
```

### 4.2 منع الوصول لأذا

```php
function guard_backup_access(PDO $pdo, array $backup): void
{
    $currentTenantId = backup_current_tenant_id();
    $backupTenantId = (int) ($backup['tenant_id'] ?? 0);
    
    if ($backupTenantId !== $currentTenantId && $backupTenantId !== 0) {
        throw new RuntimeException('لا تملك صلاحية الوصول لهذه النسخة الاحتياطية.');
    }
}
```

---

## 5. سير العمل

```
┌─────────────────────────────────────────────────────────────┐
│                    مسؤول المؤسسة (Admin)                      │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 1. يحفظ إعدادات الجدولة في صفحة الإعدادات                      │
│    - تفعيل: نعم                                            │
│    - التكرار: يومي                                         │
│    - الوقت: 02:00                                          │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. Cron Job يقرأ الإعدادات كل 15 دقيقة                       │
│    - يتحقق من tenant_id                                     │
│    - يتحقق من وقت التنفيذ                                   │
│    - يتحقق من التكرار                                       │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. ينشئ النسخة الاحتياطية في مجلد المؤسسة                    │
│    storage/backups/tenant_{id}/backup-{id}-{date}.zip      │
└─────────────────────────────────────────────────────────────┘
                              │
                              ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. يحتفظ بحد أقصى من النسخ (retention policy)               │
│    - يحذف الأقدم إذا تجاوز العدد المحدد                       │
└─────────────────────────────────────────────────────────────┘
```

---

## 6. الجدول الزمني للتنفيذ

| المكون | الوقت التقديري | الحالة |
|--------|---------------|--------|
| Cron Handler | 2 ساعة | يحتاج إنشاء |
| تطبيق Retention | 1 ساعة | يحتاج إضافة |
| معالجة الأخطاء | 1 ساعة | يحتاج إضافة |
| التوثيق | 1 ساعة | هذا المستند |