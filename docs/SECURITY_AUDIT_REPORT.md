# تقرير تدقيق النسخ الاحتياطي وأمان العزل متعدد المؤسسات
**التاريخ:** 2026-04-22
**مستوى السرية:** سري للغاية
**بواسطة:** فريق التدقيق الأمني

---

## 1. ملخص تنفيذي

| البند | الحالة | الأولوية |
|-------|--------|----------|
| عزل بيانات المستأجرين على مستوى قاعدة البيانات | ⚠️ يحتاج تحسين | عالية |
| عزل ملفات النسخ الاحتياطي | ✅ جيد | - |
| جدولة النسخ الاحتياطي التلقائي | ❌ غير مُفعّل | حرجة |
| تشفير البيانات لكل مؤسسة | ❌ غير موجود | عالية |
| Row Level Security (RLS) | ❌ غير مُفعّل | عالية |
| آليات الاستعادة المعزولة | ⚠️ جزئي | متوسط�� |

---

## 2. تحليل البنية الحالية

### 2.1 العزل على مستوى قاعدة البيانات (Database-Level Isolation)

#### ✅ الموجودة:
```
كل جدول يحتوي على عمود tenant_id
- users, customers, invoices, suppliers, employees
- system_backups, institution_settings
- accounts, products, services, etc.
```

#### ⚠️ نقاط الضعف:

**أ) لا يوجد Row Level Security (RLS)**
```sql
-- غير موجود في PostgreSQL
-- يجب إضافة:
ALTER TABLE users ENABLE ROW LEVEL SECURITY;
CREATE POLICY tenant_isolation ON users
    FOR ALL USING (tenant_id = current_setting('app.tenant_id')::INTEGER);
```

**ب) لا يوجد Role منفصل لكل مؤسسة**
```sql
-- يجب إنشاء:
CREATE ROLE tenant_{id}_readonly;
CREATE ROLE tenant_{id}_readwrite;
```

**ج) FOREIGN KEY معمموم**
```sql
-- موجود في بعض الجداول:
CONSTRAINT fk_users_tenant FOREIGN KEY (tenant_id) REFERENCES tenants(id)
-- لكن لا يمنع التعديل المباشر via SET search_path
```

### 2.2 العزل على مستوى الملفات (File-Level Isolation)

#### ✅ جيدة:
```
storage/backups/tenant_{id}/
uploads/tenants/{id}/
```

#### ⚠️ نقاط الضعف:

**أ) عدم وجود فحوصات إضافية**
```php
// في backup_service.php:81-88
$path = 'storage/backups/tenant_' . backup_current_tenant_id();
// لا يوجد تحقق من:
// - symlink traversal attack
// - path traversal injection
// - race conditions (TOCTOU)
```

**ب) لا يوجد File Permission منفصل**
```bash
# يجب أن يكون:
storage/backups/tenant_1/ → chmod 750
storage/backups/tenant_2/ → chmod 750
```

### 2.3 العزل على مستوى الأذونات (Permission Isolation)

#### ⚠️ يحتاج تحسين:

```php
// في auth.php:287-343
// يتحقق من الصلاحيات، لكنه:
// 1. لا يتحقق من tenant_id في كل استعلام
// 2. يعتمد على $_SESSION فقط
// 3. لا يوجد تحقق من IP/Device fingerprinting
```

---

## 3. ثغرات مكتشفة

### 3.1 ثغرة الحرجة (Critical)

| الرقم | الوصف | الخطورة |
|-------|-------|---------|
| V-001 | لا يوجد механизм تنفيذ تلقائي للنسخ الاحتياطي المجدولة | عالية |

**الوصف:**
الإعدادات موجودة (`backup_schedule_enabled`, `backup_time`) لكن لا يوجد:
- cron job
- scheduled task
- daemon process

**التأثير:**
النسخ الاحتياطي التلقائي لن تعمل أبداً.

### 3.2 ثغرة عالية (High)

| الرقم | الوصف | الخطورة |
|-------|-------|---------|
| V-002 | لا يوجد Row Level Security في PostgreSQL | عالية |
| V-003 | لا يوجد تشفير للنسخ الاحتياطية لكل مؤسسة | عالية |
| V-004 | لا يوجد تحقق من الـ checksum بعد الاستعادة | عالية |

### 3.3 ثغرة متوسطة (Medium)

| الرقم | الوصف | الخطورة |
|-------|-------|---------|
| V-005 | مسار النسخ الاحتياطي قابل للتلاعب (Path Traversal) | متوسطة |
| V-006 | لا يوجد تنبيه بالبريد الإلكتروني | متوسطة |
| V-007 | لا يوجد سجل تدقيق للنسخ الاحتياطي المُحذوفة | متوسطة |

---

## 4. التوصيات

### 4.1 إجراءات فورية ( Immediate)

```
1. تنفيذ آلية النسخ الاحتياطي التلقائي (cron job)
2. تفعيل Row Level Security
3. إضافة فحوصات integrity (checksum verification)
```

### 4.2 إجراءات قصيرة المدى (Short-term)

```
1. تنفيذ تشفير per-tenant
2. إضافة تنبيهات البريد
3. تحسين سجل التدقيق
```

### 4.3 إجراءات طويلة المدى (Long-term)

```
1.移行 إلى PostgreSQL RLS كامل
2. تنفيذ per-tenant encryption keys
3. إضافة audit logging مركزي
```

---

## 5. قائمة التحقق من العزل

### 5.1 العزل على مستوى قاعدة البيانات

- [ ] التحقق من وجود `tenant_id` في جميع الجداول
- [ ] التحقق من وجود CONSTRAINT FOREIGN KEY لـ tenants
- [ ] التحقق من وجود فهارس (INDEX) على tenant_id
- [ ] تفعيل Row Level Security
- [ ] إنشاء Roles منفصلة لكل مؤسسة

### 5.2 العزل على مستوى الملفات

- [ ] التحقق من وجود مجلد منفصل لكل مؤسسة
- [ ] التحقق من File Permissions
- [ ] التحقق من عدم وجود symbolic links
- [ ] التحقق من تشفير الملفات الحساسة

### 5.3 العزل على مستوى التطبيقات

- [ ] التحقق من تصفية الاستعلامات حسب tenant_id
- [ ] التحقق من CSRF protection
- [ ] التحقق من session timeout
- [ ] التحقق من IP binding

---

## 6. الخلاصة

النظام يحتوي على بنية عزل أساسية جيدة، لكنه يحتاج:
1. **تفعيل Row Level Security**
2. **تنفيذ آلية النسخ الاحتياطي التلقائي**
3. **إضافة التشفير per-tenant**
4. **تحسين سجل التدقيق**

**الدرجة الإجمالية:** 6/10

---

**توقيع:** _____________
**التاريخ:** _____________