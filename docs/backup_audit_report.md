# تقرير تدقيق النسخ الاحتياطي وأمن العزل بين المؤسسات

**تاريخ التدقيق:** 2026-04-22
**مشروع:** Car Detailing Multi-tenant System
**المراجع:** `includes/backup_service.php`, `includes/tenant.php`, `modules/settings/backup.php`

---

## 1. الملخص التنفيذي

| البند | الحالة | التقييم |
|-------|-------|----------|
| عزل النسخ الاحتياطية على مستوى الملفات | ✅ | جيد |
| عزل إعدادات النسخ الاحتياطي لكل مؤسسة | ✅ | جيد |
| عزل السجلات (records) على مستوى قاعدة البيانات | ✅ | جيد |
| تعطيل الاستعادة الكاملة (Full Restore) | ✅ | مفعل |
| تشفير ملفات النسخ الاحتياطية | ⚠️ | يحتاج تحسين |
| آلية المصادقة والتحقق من هوية المؤسسة | ⚠️ | يحتاج تحسين |
| مراقبة التنبيهات والتتبع (Audit Trail) | ⚠️ | جزئي |

---

## 2. تفاصيل الفحص

### 2.1 العزل على مستوى نظام الملفات

**المسار:** `storage/backups/tenant_{tenant_id}/`

```php
// backup_service.php:81-88
function backup_storage_root(): string
{
    $path = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'backups' . DIRECTORY_SEPARATOR . 'tenant_' . backup_current_tenant_id();
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
    return $path;
}
```

**النتائج:**
- ✅ كل مؤسسة لديها مجلد منفصل: `tenant_1/`, `tenant_2/`...
- ✅ اسم الملف يتضمن `tenant_id`: `backup-1-20260422-143000.zip`
- ⚠️ أذونات المجلد: `0755` — يسمح بالقراءة لأي مستخدم على الخادم
- ⚠️ لا يوجد تشفير على مستوى الملفات

**التوصية:** تشفير الملفات باستخدام مفتاح خاص بالمؤسسة قبل التخزين.

---

### 2.2 العزل على مستوى قاعدة البيانات

**الجدول:** `system_backups`

```sql
CREATE TABLE IF NOT EXISTS system_backups (
    id BIGSERIAL PRIMARY KEY,
    tenant_id INTEGER DEFAULT NULL,
    backup_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(255) NOT NULL,
    -- ...
)
```

```php
// backup_service.php:337-379 - list_system_backups
function list_system_backups(PDO $pdo, int $limit = 100): array
{
    // ...
    if ($hasTenant) {
        $sql .= ' WHERE b.tenant_id = ? OR b.tenant_id IS NULL';
        $params[] = backup_current_tenant_id();
    }
    // ...
}
```

**النتائج:**
- ✅ `tenant_id` موجود في جدول `system_backups`
- ✅ جميع الاستعلامات تُعامل حسب `tenant_id` الخاص بالمستخدم الحالي
- ✅ `get_backup_by_id()` تتحقق من `tenant_id` عند الاسترجاع
- ✅ `delete_backup_record()` تشترط ownership

---

### 2.3 العزل على مستوى إعدادات النسخ الاحتياطي

**الجدول:** `institution_settings`

```php
// backup_service.php:202-220
if ($hasTenant) {
    $sql = 'SELECT ... FROM institution_settings WHERE tenant_id = ?';
    $params[] = backup_current_tenant_id();
}
// backup_service.php:303-305
$sql = 'UPDATE institution_settings SET ... WHERE tenant_id = ?';
$params = array_merge(array_values($settings), [backup_current_tenant_id()]);
```

**النتائج:**
- ✅ كل مؤسسة تمتلك سجل إعدادات مستقل في `institution_settings`
- ✅ إعدادات الجدولة (`backup_schedule_enabled`, `backup_frequency`, `backup_time`) خاصة بكل مؤسسة
- ✅ الإعدادات لا تتسرب بين المؤسسات

---

### 2.4 تعطيل الاستعادة الكاملة

```php
// backup_service.php:64-72
function backup_restore_disabled(PDO $pdo): bool
{
    return backup_multi_tenant_mode($pdo);
}
function backup_restore_disabled_reason(): string
{
    return 'تم تعطيل الاستعادة الكاملة لأن النظام يعمل بوضع متعدد المؤسسات. استخدم الاستعادة المعزولة الخاصة بالمؤسسة فقط.';
}
```

**النتائج:**
- ✅ `restore_system_backup_archive()` يعرض رسالة رفض واضحة
- ✅ `restore_uploaded_backup()` يعرض رسالة رفض واضحة
- ✅ الواجهة تُظهر تنبيه "الاستعادة الكاملة غير مفعلة"

---

### 2.5 العزل على مستوى جلسات الدخول

```php
// tenant.php:122-126
function current_tenant_id(): int
{
    $tenantId = (int) ($_SESSION['tenant_id'] ?? 0);
    return $tenantId > 0 ? $tenantId : tenant_default_id();
}
```

**النتائج:**
- ✅ `tenant_id` يُحدد من الجلسة عند تسجيل الدخول
- ✅ `entity_belongs_to_tenant()` تتحقق من ownership لأي كيان
- ⚠️ لا يوجد تدقيق (audit) لكل عملية نسخ احتياطي

---

## 3. الثغرات المحددة

### ثغرة #1: عدم وجود تشفير للملفات

**الخطورة:** متوسط
**الوصف:** ملفات النسخ الاحتياطي تُخزن بدون تشفير. أي مستخدم يمكنه قراءة الملفات إذا حصل على صلاحية القراءة.

**التأثير:** تسرب بيانات المؤسسة في حال الوصول غير المصرح به.

**التوصية:** إضافة تشفير AES-256 لكل ملف نسخة احتياطية باستخدام مفتاح خاص بالمؤسسة.

---

### ثغرة #2: أذونات الملفات مرتخية

**الخطورة:** منخفض
**الوصف:** المجلدات تُنشأ بـ `0755` مما يسمح بالقراءة من أي مستخدم على النظام.

**التوصية:** استخدام `0750` أو `0700` لمجلدات النسخ الاحتياطي.

---

### ثغرة #3: عدم وجود سجل تدقيق (Audit Log) مفصل

**الخطورة:** متوسط
**الوصف:** لا يُسجل من قام بإنشاء أو استعادة أو حذف أي نسخة احتياطية per-tenant.

**التوصية:** إضافة جدول `backup_audit_log` لتسجيل كل العمليات.

---

### ثغرة #4: عدم وجود آلية التحقق من سلامة البيانات (Integrity Check)

**الخطورة:** منخفض
**الوصف:** يُحسب `checksum_sha1` لكنه لا يُستخدم للتحقق عند الاستعادة.

**التوصية:** التحقق من `checksum_sha1` قبل وأثناء الاستعادة.

---

## 4. التقييم النهائي

| المعيار | الحالة |
|---------|-------|
| عزل التكوين (Configuration Isolation) | ✅ ناجح |
| عزل البيانات (Data Isolation) | ✅ ناجح |
| عزل الوصول (Access Isolation) | ✅ ناجح |
| السرية (Confidentiality) | ⚠️ يحتاج تشفير |
| السلامة (Integrity) | ⚠️ يحتاج تحقق |
| التتبع (Auditability) | ⚠️ يحتاج تحسين |

**الخلاصة:** النظام يطبق مبدأ العزل بشكل أساسي، لكن يحتاج تحسينات أمنية إضافية في التشفير والتتبع.

---

## 5. قائمة التحسينات المطلوبة

| الأولوية | التحسين |
|-----------|---------|
| عالية | إضافة تشفير AES-256 لملفات النسخ الاحتياطي |
| عالية | تغيير أذونات المجلدات إلى `0700` |
| متوسطة | إضافة سجل تدقيق للنسخ الاحتياطي |
| متوسطة | آلية تحقق من checksum عند الاستعادة |
| منخفضة | إضافة تنبيه عند فشل النسخة لأي مؤسسة |