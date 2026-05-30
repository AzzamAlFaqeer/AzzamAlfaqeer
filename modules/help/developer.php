<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_login();

$page_title = 'معلومات المبرمج';
$developerContact = [
    'phone' => '0561279370',
    'email' => 'eng.azzam0@gmail.com',
];

try {
    if (
        auth_table_exists($pdo, 'institution_settings')
        && function_exists('tenant_column_exists')
        && tenant_column_exists($pdo, 'institution_settings', 'developer_phone')
        && tenant_column_exists($pdo, 'institution_settings', 'developer_email')
    ) {
        $tenantId = current_tenant_id();
        $sql = 'SELECT developer_phone, developer_email FROM institution_settings';
        $params = [];

        if (tenant_column_exists($pdo, 'institution_settings', 'tenant_id')) {
            $sql .= ' WHERE tenant_id = ?';
            $params[] = $tenantId;
        }

        $sql .= ' ORDER BY id ASC LIMIT 1';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        if (!empty($row['developer_phone'])) {
            $developerContact['phone'] = (string) $row['developer_phone'];
        }
        if (!empty($row['developer_email'])) {
            $developerContact['email'] = (string) $row['developer_email'];
        }
    }
} catch (Throwable $e) {
    // Keep safe defaults if the database schema is older or unavailable.
}

include '../../includes/header.php';
?>
<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-xl-8 col-lg-10">
            <div class="card border-0 shadow-sm overflow-hidden">
                <div class="card-body p-0">
                    <div class="p-4 p-lg-5 text-white" style="background: linear-gradient(135deg, #1E1F35 0%, #5A6DB5 55%, #895F91 100%);">
                        <div class="d-flex align-items-center gap-3 flex-wrap">
                            <div class="rounded-circle bg-white bg-opacity-10 d-inline-flex align-items-center justify-content-center" style="width:72px;height:72px;">
                                <i class="fas fa-code fs-2"></i>
                            </div>
                            <div>
                                <div class="small opacity-75 mb-1">إعداد وتطوير النظام</div>
                                <h2 class="mb-1 fw-bold">فريق تطوير النظام</h2>
                                <div class="opacity-75">حلول ويب ولوحات إدارة وتشغيل محاسبي</div>
                            </div>
                        </div>
                    </div>

                    <div class="p-4 p-lg-5">
                        <div class="row g-4 mb-4">
                            <div class="col-md-6">
                                <div class="border rounded-4 p-4 h-100 bg-light-subtle">
                                    <div class="text-muted mb-2">الدور المهني</div>
                                    <div class="fw-bold fs-5 mb-2">تصميم وتطوير الأنظمة</div>
                                    <div class="text-muted">تطوير حلول تشغيلية ومحاسبية مخصصة مع التركيز على الوضوح، الاستقرار، وقابلية التوسع.</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="border rounded-4 p-4 h-100">
                                    <div class="text-muted mb-2">معلومات الدعم</div>
                                    <div class="fw-bold fs-4 mb-2">الدعم الفني المؤسسي</div>
                                    <div class="text-muted mb-3">للتواصل بشأن التعديلات أو التطوير أو الدعم الفني، يمكن استخدام بيانات التواصل التالية:</div>
                                    <div class="d-flex flex-column gap-3">
                                        <div class="alert alert-success mb-0 d-flex align-items-center gap-2">
                                            <i class="fas fa-phone-alt"></i>
                                            <span dir="ltr"><?php echo htmlspecialchars($developerContact['phone'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                        <div class="alert alert-info mb-0 d-flex align-items-center gap-2">
                                            <i class="fas fa-envelope"></i>
                                            <span dir="ltr"><?php echo htmlspecialchars($developerContact['email'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="border rounded-4 p-4">
                            <h5 class="fw-bold mb-3">نبذة مختصرة</h5>
                            <p class="text-muted mb-3">
                                هذا النظام تم إعداده وتطويره ليدعم الأعمال التشغيلية والمحاسبية اليومية بشكل عملي ومنظم،
                                مع الاهتمام بتبسيط الإجراءات وتوفير تقارير واضحة تساعد على المتابعة واتخاذ القرار.
                            </p>
                            <p class="text-muted mb-0">
                                التطوير يشمل بناء أنظمة الويب ولوحات الإدارة والربط التشغيلي، إلى جانب حلول رقمية
                                قابلة للتخصيص حسب احتياج المنشأة.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include '../../includes/footer.php'; ?>
