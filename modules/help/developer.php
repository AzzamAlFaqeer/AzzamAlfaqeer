<?php
require_once '../../config/database.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';

require_login();

$page_title = 'معلومات المبرمج';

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
                                    <div class="text-muted mb-3">إذا احتجت تعديلًا أو تخصيصًا، راجع جهة إدارة النظام أو فريق الدعم الداخلي الخاص بالمؤسسة.</div>
                                    <div class="alert alert-info mb-0">
                                        هذا القسم تعريفي فقط ولا يعرض بيانات شخصية أو وسائل تواصل فردية.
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
