<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/legacy_backup_tools.php';
require_once '../../includes/backup_service.php';

require_admin();


$page_title = 'النسخ الاحتياطي والاستعادة';
$success_message = '';
$error_message = '';

ensure_backup_settings_row($pdo);
$summary = get_backup_summary($pdo);
$settings = $summary['settings'];
$backups = list_system_backups($pdo, 100);
$restoreDisabled = backup_restore_disabled($pdo);
$restoreDisabledReason = $restoreDisabled ? backup_restore_disabled_reason() : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf();
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'save_settings') {
            save_backup_settings($pdo, $_POST, (int) ($_SESSION['user_id'] ?? 0));
            $success_message = 'تم حفظ إعدادات النسخ الاحتياطي بنجاح.';
        } elseif ($action === 'create_backup') {
            $result = create_system_backup($pdo, [
                'type' => 'manual',
                'created_by' => (int) ($_SESSION['user_id'] ?? 0),
                'include_uploads' => !empty($_POST['include_uploads']),
                'target_path' => trim((string) ($_POST['manual_target_path'] ?? '')),
                'notes' => 'نسخة احتياطية يدوية من صفحة الإعدادات',
            ]);
            $success_message = 'تم إنشاء النسخة الاحتياطية بنجاح: ' . $result['file_name'] . ' في المسار ' . $result['file_path'];
        } elseif ($action === 'restore_uploaded_backup') {
            $upload = $_FILES['backup_file'] ?? [];
            $uploadPath = (string) ($upload['tmp_name'] ?? '');
            if (backup_detect_legacy_mysql_dump($uploadPath)['legacy'] ?? false) {
                throw new RuntimeException(backup_legacy_mysql_message($uploadPath));
            }
            restore_uploaded_backup($pdo, $upload, (int) ($_SESSION['user_id'] ?? 0));
            $success_message = 'تمت استعادة النسخة الاحتياطية المرفوعة بنجاح.';
        } elseif ($action === 'restore_saved_backup') {
            $backup = get_backup_by_id($pdo, (int) ($_POST['backup_id'] ?? 0));
            if (!$backup) {
                throw new RuntimeException('النسخة الاحتياطية المحددة غير موجودة.');
            }
            $absolutePath = backup_absolute_path_from_record($backup);
            $legacyInfo = backup_detect_legacy_mysql_dump($absolutePath);
            if (!empty($legacyInfo['legacy'])) {
                throw new RuntimeException(backup_legacy_mysql_message($absolutePath));
            }
            restore_system_backup_archive($pdo, $absolutePath, (int) ($_SESSION['user_id'] ?? 0));
            $success_message = 'تمت استعادة النسخة الاحتياطية بنجاح.';
        } elseif ($action === 'delete_backup') {
            delete_backup_record($pdo, (int) ($_POST['backup_id'] ?? 0));
            $success_message = 'تم حذف النسخة الاحتياطية المحددة.';
        }

        $summary = get_backup_summary($pdo);
        $settings = $summary['settings'];
        $backups = list_system_backups($pdo, 100);
    } catch (Throwable $e) {
        if ($action === 'create_backup') {
            write_backup_status($pdo, 'failed', 'فشل إنشاء النسخة الاحتياطية اليدوية: ' . $e->getMessage());
        }
        $error_message = $e->getMessage();
    }
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <?php if ($restoreDisabled): ?>
        <div class="alert alert-warning">
            <?php echo htmlspecialchars($restoreDisabledReason); ?>
        </div>
    <?php endif; ?>
    <div class="row g-4">
        <div class="col-xl-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header">إعدادات النسخ الاحتياطي التلقائي</div>
                <div class="card-body">
                    <form method="POST" class="row g-3">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="save_settings">

                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="backup_schedule_enabled" value="1" id="backupScheduleEnabled" <?= (int) $settings['backup_schedule_enabled'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="backupScheduleEnabled">تفعيل النسخ الاحتياطي التلقائي</label>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">التكرار</label>
                            <select class="form-select" name="backup_frequency" id="backupFrequency">
                                <option value="daily" <?= $settings['backup_frequency'] === 'daily' ? 'selected' : '' ?>>يومي</option>
                                <option value="weekly" <?= $settings['backup_frequency'] === 'weekly' ? 'selected' : '' ?>>أسبوعي</option>
                                <option value="monthly" <?= $settings['backup_frequency'] === 'monthly' ? 'selected' : '' ?>>شهري</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">الوقت</label>
                            <input type="time" class="form-control" name="backup_time" value="<?= htmlspecialchars($settings['backup_time']) ?>">
                        </div>

                        <div class="col-md-6" id="weeklyDayWrap">
                            <label class="form-label">يوم الأسبوع</label>
                            <select class="form-select" name="backup_day_of_week">
                                <?php $dowNames = ['الأحد','الاثنين','الثلاثاء','الأربعاء','الخميس','الجمعة','السبت']; ?>
                                <?php foreach ($dowNames as $dow => $label): ?>
                                    <option value="<?= $dow ?>" <?= (int) $settings['backup_day_of_week'] === $dow ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6" id="monthlyDayWrap">
                            <label class="form-label">يوم الشهر</label>
                            <input type="number" class="form-control" name="backup_day_of_month" min="1" max="28" value="<?= (int) $settings['backup_day_of_month'] ?>">
                            <div class="form-text">حتى 28 لضمان التوافق مع كل الشهور.</div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" name="backup_include_uploads" value="1" id="backupIncludeUploads" <?= (int) $settings['backup_include_uploads'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="backupIncludeUploads">تضمين مجلد الملفات المرفوعة</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">عدد النسخ المحتفظ بها</label>
                            <input type="number" class="form-control" name="backup_retention_count" min="1" max="100" value="<?= (int) $settings['backup_retention_count'] ?>">
                        </div>

                        <div class="col-md-6">
                            <div class="form-check form-switch mt-4">
                                <input class="form-check-input" type="checkbox" name="backup_alert_enabled" value="1" id="backupAlertEnabled" <?= (int) $settings['backup_alert_enabled'] === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="backupAlertEnabled">تفعيل تنبيه التأخر في النسخ</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">مهلة التنبيه بالساعات</label>
                            <input type="number" class="form-control" name="backup_alert_hours" min="1" max="720" value="<?= (int) $settings['backup_alert_hours'] ?>">
                        </div>

                        <div class="col-12 d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header">تنفيذ يدوي سريع</div>
                <div class="card-body">
                    <form method="POST" class="row g-3 mb-4">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="create_backup">
                        <div class="col-12">
                            <label class="form-label">مسار حفظ النسخة اليدوية</label>
                            <input type="text" class="form-control" name="manual_target_path" dir="ltr" placeholder="مثال: C:\Backups أو C:\Backups\backup-manual.tar.gz">
                            <div class="form-text">اتركه فارغًا للحفظ في المسار الافتراضي: <code><?= htmlspecialchars(str_replace('\\', '/', backup_storage_root())) ?></code></div>
                        </div>
                        <div class="col-12">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="include_uploads" value="1" id="manualIncludeUploads" checked>
                                <label class="form-check-label" for="manualIncludeUploads">تضمين الملفات المرفوعة مع النسخة اليدوية</label>
                            </div>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-success">إنشاء نسخة احتياطية الآن</button>
                        </div>
                    </form>

                    <hr>

                    <form method="POST" enctype="multipart/form-data" class="row g-3" onsubmit="return confirm('تأكيد استعادة نسخة احتياطية مرفوعة؟ سيتم استبدال بيانات النظام الحالية.');">
                        <?= csrf_input() ?>
                        <input type="hidden" name="action" value="restore_uploaded_backup">
                        <div class="col-12">
                            <label class="form-label">استعادة من ملف ZIP</label>
                            <input type="file" class="form-control" name="backup_file" accept=".zip,.tar,.tar.gz,.tgz" required <?php echo $restoreDisabled ? 'disabled' : ''; ?>>
                            <div class="form-text text-danger">هذه العملية تستبدل قاعدة البيانات الحالية وملفات الرفع الموجودة داخل النسخة.</div>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-outline-danger" <?php echo $restoreDisabled ? 'disabled' : ''; ?>>استعادة من الملف المرفوع</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header">الحالة الحالية</div>
                <div class="card-body">
                    <div class="mb-3"><strong>آخر نسخة ناجحة:</strong> <?= !empty($summary['last_backup_at']) ? htmlspecialchars($summary['last_backup_at']) : 'لا يوجد' ?></div>
                    <div class="mb-3"><strong>آخر حالة مسجلة:</strong> <?= htmlspecialchars($settings['last_backup_status'] ?: 'غير محددة') ?></div>
                    <div class="mb-0"><strong>رسالة المتابعة:</strong> <?= htmlspecialchars($settings['last_backup_message'] ?: '-') ?></div>
                </div>
            </div>
        </div>

        <div class="col-xl-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <span>سجل النسخ الاحتياطية</span>
                    <small class="text-muted">يمكن تنزيل النسخة أو استعادتها أو حذفها</small>
                </div>
                <div class="card-body">
                    <?php if ($backups): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>الاسم</th>
                                        <th>النوع</th>
                                        <th>الحجم</th>
                                        <th>الملفات</th>
                                        <th>الحالة</th>
                                        <th>الإنشاء</th>
                                        <th>آخر استعادة</th>
                                        <th>الإجراءات</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($backups as $backup): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($backup['backup_name']) ?></strong>
                                                <div class="small text-muted"><?= htmlspecialchars($backup['created_by_name'] ?: '-') ?></div>
                                                <div class="small text-muted" dir="ltr"><?= htmlspecialchars($backup['file_path']) ?></div>
                                            </td>
                                            <td><?= $backup['backup_type'] === 'auto' ? 'تلقائي' : 'يدوي' ?></td>
                                            <td><?= number_format(((float) $backup['file_size']) / 1048576, 2) ?> MB</td>
                                            <td><?= (int) $backup['includes_uploads'] === 1 ? 'قاعدة + ملفات' : 'قاعدة فقط' ?></td>
                                            <td><span class="badge <?= $backup['status'] === 'ready' ? 'bg-success' : 'bg-secondary' ?>"><?= htmlspecialchars($backup['status']) ?></span></td>
                                            <td><?= htmlspecialchars($backup['created_at']) ?></td>
                                            <td><?= htmlspecialchars($backup['restored_at'] ?: '-') ?></td>
                                            <td class="d-flex flex-wrap gap-2">
                                                <a class="btn btn-sm btn-outline-primary" href="backup_download.php?id=<?= (int) $backup['id'] ?>">تنزيل</a>
                                                <form method="POST" onsubmit="return confirm('تأكيد استعادة هذه النسخة الاحتياطية؟ سيتم استبدال بيانات النظام الحالية.');" class="d-inline">
                                                    <?= csrf_input() ?>
                                                    <input type="hidden" name="action" value="restore_saved_backup">
                                                    <input type="hidden" name="backup_id" value="<?= (int) $backup['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger" <?php echo $restoreDisabled ? 'disabled' : ''; ?>>استعادة</button>
                                                </form>
                                                <form method="POST" onsubmit="return confirm('تأكيد حذف هذه النسخة الاحتياطية؟');" class="d-inline">
                                                    <?= csrf_input() ?>
                                                    <input type="hidden" name="action" value="delete_backup">
                                                    <input type="hidden" name="backup_id" value="<?= (int) $backup['id'] ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">حذف</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-5">لا توجد نسخ احتياطية محفوظة بعد.</div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function toggleScheduleFields() {
    const frequency = document.getElementById('backupFrequency').value;
    document.getElementById('weeklyDayWrap').style.display = frequency === 'weekly' ? 'block' : 'none';
    document.getElementById('monthlyDayWrap').style.display = frequency === 'monthly' ? 'block' : 'none';
}

document.addEventListener('DOMContentLoaded', function () {
    const frequency = document.getElementById('backupFrequency');
    if (frequency) {
        frequency.addEventListener('change', toggleScheduleFields);
        toggleScheduleFields();
    }
});
</script>
<?php include '../../includes/footer.php'; ?>

