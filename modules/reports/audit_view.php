<?php
// Normal (non-print) view for the audit report.
?>
<div class="container-fluid">
    <div class="card mb-4 shadow-sm border-0">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <h5 class="mb-1">سجل التدقيق</h5>
                    <div class="text-muted">ابحث عن أي عملية، ومن نفذها، ومتى تمت، مع السياق الكامل.</div>
                    <div class="mt-2">
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">الفلاتر النشطة: <?php echo number_format((int) $activeFiltersCount); ?></span>
                        <?php if ($activeFiltersLabels !== []): ?>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <?php foreach ($activeFiltersLabels as $activeFilterKey => $activeFilterLabel): ?>
                                    <a class="badge rounded-pill bg-light text-dark border text-decoration-none" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, [$activeFilterKey => $activeFilterResetValue($activeFilterKey)])); ?>"><?php echo htmlspecialchars($activeFilterLabel); ?></a>
                                <?php endforeach; ?>
                            </div>
                            <div class="text-muted small mt-2">انقر على أي بادج لإزالة الفلتر مباشرة.</div>
                            <div class="mt-2">
                                <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['user_id' => 0, 'action' => '', 'module' => '', 'entity_type' => '', 'entity_id' => 0, 'request_id' => '', 'search' => '', 'has_details' => '', 'no_details' => '', 'date_from' => '', 'date_to' => '', 'sort' => 'newest', 'per_page' => 50])); ?>">إزالة الكل</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <button type="button" class="btn btn-outline-secondary" data-copy-value="<?php echo htmlspecialchars(audit_report_filters_url($filters)); ?>">نسخ الرابط</button>
                    <button type="button" class="btn btn-outline-secondary" data-toggle-details>فتح/إغلاق الكل</button>
                    <a class="btn btn-outline-primary" href="<?php echo htmlspecialchars(report_print_url(['export' => 'csv'])); ?>">تصدير CSV</a>
                    <a class="btn btn-outline-info" href="<?php echo htmlspecialchars(report_print_url(['export' => 'excel'])); ?>">تصدير Excel</a>
                    <a class="btn btn-outline-danger" href="<?php echo htmlspecialchars(report_print_url(['pdf' => '1'])); ?>" target="_blank">تصدير PDF</a>
                    <a class="btn btn-outline-success" href="<?php echo htmlspecialchars(report_print_url()); ?>" target="_blank">طباعة</a>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label">من</label>
                    <input type="date" class="form-control" name="date_from" value="<?php echo htmlspecialchars($filters['date_from']); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">إلى</label>
                    <input type="date" class="form-control" name="date_to" value="<?php echo htmlspecialchars($filters['date_to']); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">الترتيب</label>
                    <select class="form-select" name="sort">
                        <option value="newest" <?php echo $filters['sort'] === 'newest' ? 'selected' : ''; ?>>الأحدث أولًا</option>
                        <option value="oldest" <?php echo $filters['sort'] === 'oldest' ? 'selected' : ''; ?>>الأقدم أولًا</option>
                        <option value="user_desc" <?php echo $filters['sort'] === 'user_desc' ? 'selected' : ''; ?>>المستخدمون: تنازلي</option>
                        <option value="user_asc" <?php echo $filters['sort'] === 'user_asc' ? 'selected' : ''; ?>>المستخدمون: تصاعدي</option>
                        <option value="module_desc" <?php echo $filters['sort'] === 'module_desc' ? 'selected' : ''; ?>>الوحدات: تنازلي</option>
                        <option value="module_asc" <?php echo $filters['sort'] === 'module_asc' ? 'selected' : ''; ?>>الوحدات: تصاعدي</option>
                        <option value="entity_desc" <?php echo $filters['sort'] === 'entity_desc' ? 'selected' : ''; ?>>المرجع: تنازلي</option>
                        <option value="entity_asc" <?php echo $filters['sort'] === 'entity_asc' ? 'selected' : ''; ?>>المرجع: تصاعدي</option>
                        <option value="request_desc" <?php echo $filters['sort'] === 'request_desc' ? 'selected' : ''; ?>>رقم الطلب: تنازلي</option>
                        <option value="request_asc" <?php echo $filters['sort'] === 'request_asc' ? 'selected' : ''; ?>>رقم الطلب: تصاعدي</option>
                        <option value="ip_desc" <?php echo $filters['sort'] === 'ip_desc' ? 'selected' : ''; ?>>IP: تنازلي</option>
                        <option value="ip_asc" <?php echo $filters['sort'] === 'ip_asc' ? 'selected' : ''; ?>>IP: تصاعدي</option>
                        <option value="description_desc" <?php echo $filters['sort'] === 'description_desc' ? 'selected' : ''; ?>>الوصف: تنازلي</option>
                        <option value="description_asc" <?php echo $filters['sort'] === 'description_asc' ? 'selected' : ''; ?>>الوصف: تصاعدي</option>
                        <option value="action_desc" <?php echo $filters['sort'] === 'action_desc' ? 'selected' : ''; ?>>العمليات: تنازلي</option>
                        <option value="action_asc" <?php echo $filters['sort'] === 'action_asc' ? 'selected' : ''; ?>>العمليات: تصاعدي</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">لكل صفحة</label>
                    <select class="form-select" name="per_page">
                        <option value="25" <?php echo $filters['per_page'] === 25 ? 'selected' : ''; ?>>25</option>
                        <option value="50" <?php echo $filters['per_page'] === 50 ? 'selected' : ''; ?>>50</option>
                        <option value="100" <?php echo $filters['per_page'] === 100 ? 'selected' : ''; ?>>100</option>
                        <option value="200" <?php echo $filters['per_page'] === 200 ? 'selected' : ''; ?>>200</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">المستخدم</label>
                    <select class="form-select" name="user_id">
                        <option value="0">الكل</option>
                        <?php foreach ($users as $user): ?>
                            <?php $label = trim((string) ($user['full_name'] ?? '')) !== '' ? (string) $user['full_name'] : (string) ($user['username'] ?? ('#' . $user['id'])); ?>
                            <option value="<?php echo (int) $user['id']; ?>" <?php echo $filters['user_id'] === (int) $user['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">العملية</label>
                    <input type="text" class="form-control" name="action" value="<?php echo htmlspecialchars($filters['action']); ?>" placeholder="invoice_create">
                </div>
                <div class="col-md-2">
                    <label class="form-label">الوحدة</label>
                    <input type="text" class="form-control" name="module" value="<?php echo htmlspecialchars($filters['module']); ?>" placeholder="invoices">
                </div>
                <div class="col-md-2">
                    <label class="form-label">نوع المرجع</label>
                    <input type="text" class="form-control" name="entity_type" value="<?php echo htmlspecialchars($filters['entity_type']); ?>" placeholder="invoice">
                </div>
                <div class="col-md-2">
                    <label class="form-label">رقم المرجع</label>
                    <input type="number" min="0" class="form-control" name="entity_id" value="<?php echo (int) $filters['entity_id']; ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">رقم الطلب</label>
                    <input type="text" class="form-control" name="request_id" value="<?php echo htmlspecialchars($filters['request_id']); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">بحث شامل</label>
                    <input type="text" class="form-control" name="search" value="<?php echo htmlspecialchars($filters['search']); ?>" placeholder="اسم المستخدم أو الوصف أو التفاصيل أو IP">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">تصفية</button>
                </div>
                <div class="col-md-2">
                    <a class="btn btn-outline-secondary w-100" href="audit.php">إعادة ضبط</a>
                </div>
                <div class="col-md-2">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="has_details" name="has_details" value="1" <?php echo $filters['has_details'] > 0 ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="has_details">مع تفاصيل فقط</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <div class="form-check mt-4">
                        <input class="form-check-input" type="checkbox" id="no_details" name="no_details" value="1" <?php echo $filters['no_details'] > 0 ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="no_details">بدون تفاصيل</label>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="border rounded-3 p-3 bg-light"><div class="text-muted small">إجمالي السجلات</div><div class="fs-3 fw-bold"><?php echo number_format((int) $summary['events']); ?></div></div></div>
        <div class="col-md-4"><div class="border rounded-3 p-3 bg-light"><div class="text-muted small">المستخدمون</div><div class="fs-3 fw-bold"><?php echo number_format((int) $summary['users']); ?></div></div></div>
        <div class="col-md-4"><div class="border rounded-3 p-3 bg-light"><div class="text-muted small">العمليات المختلفة</div><div class="fs-3 fw-bold"><?php echo number_format((int) $summary['actions']); ?></div></div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">أكثر الوحدات نشاطًا</div>
                <div class="card-body"><?php if ($topModules): ?><div class="list-group list-group-flush"><?php foreach ($topModules as $module): ?><div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><?php echo htmlspecialchars((string) $module['label']); ?></span><span class="badge bg-primary rounded-pill"><?php echo number_format((int) $module['total']); ?></span></div><?php endforeach; ?></div><?php else: ?><div class="text-muted">لا توجد بيانات متاحة.</div><?php endif; ?></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">أكثر العمليات تكرارًا</div>
                <div class="card-body"><?php if ($topActions): ?><div class="list-group list-group-flush"><?php foreach ($topActions as $action): ?><div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><?php echo htmlspecialchars(audit_report_label((string) $action['label'])); ?></span><span class="badge bg-success rounded-pill"><?php echo number_format((int) $action['total']); ?></span></div><?php endforeach; ?></div><?php else: ?><div class="text-muted">لا توجد بيانات متاحة.</div><?php endif; ?></div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">أكثر المستخدمين نشاطًا</div>
                <div class="card-body"><?php if ($topUsers): ?><div class="list-group list-group-flush"><?php foreach ($topUsers as $user): ?><div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><?php echo htmlspecialchars((string) $user['label']); ?></span><span class="badge bg-dark rounded-pill"><?php echo number_format((int) $user['total']); ?></span></div><?php endforeach; ?></div><?php else: ?><div class="text-muted">لا توجد بيانات متاحة.</div><?php endif; ?></div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white fw-bold">أكثر أنواع الكيانات ظهورًا</div>
                <div class="card-body"><?php if ($topEntityTypes): ?><div class="list-group list-group-flush"><?php foreach ($topEntityTypes as $entityType): ?><div class="list-group-item d-flex justify-content-between align-items-center px-0"><span><?php echo htmlspecialchars((string) $entityType['label']); ?></span><span class="badge bg-info text-dark rounded-pill"><?php echo number_format((int) $entityType['total']); ?></span></div><?php endforeach; ?></div><?php else: ?><div class="text-muted">لا توجد بيانات متاحة.</div><?php endif; ?></div>
            </div>
        </div>
    </div>

    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-3">
                <div>
                    <div class="fw-bold">الاختصارات السريعة</div>
                    <div class="text-muted small">انتقل بسرعة إلى أكثر الفلاتر استخدامًا.</div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'newest'])); ?>">الأحدث</a>
                    <a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'oldest'])); ?>">الأقدم</a>
                    <a class="btn btn-sm btn-outline-dark" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'user_desc'])); ?>">المستخدمون</a>
                    <a class="btn btn-sm btn-outline-info" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'module_desc'])); ?>">الوحدات</a>
                    <a class="btn btn-sm btn-outline-warning" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'entity_desc'])); ?>">المرجع</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'request_desc'])); ?>">رقم الطلب</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'ip_desc'])); ?>">IP</a>
                    <a class="btn btn-sm btn-outline-secondary" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'description_desc'])); ?>">الوصف</a>
                    <a class="btn btn-sm btn-outline-success" href="<?php echo htmlspecialchars(audit_report_filters_url($filters, ['sort' => 'action_desc'])); ?>">العمليات</a>
                </div>
            </div>
        </div>
    </div>

    <?php if ($rows): ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm table-striped align-middle">
                        <thead>
                            <tr>
                                <th>التاريخ</th>
                                <th>المستخدم</th>
                                <th>العملية</th>
                                <th>الوحدة</th>
                                <th>المرجع</th>
                                <th>رقم الطلب</th>
                                <th>الوصف</th>
                                <th>التفاصيل</th>
                                <th>الأصل</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php
                                    $userName = trim((string) ($row['full_name'] ?? '')) !== '' ? (string) $row['full_name'] : trim((string) ($row['username'] ?? ''));
                                    if ($userName === '') {
                                        $userName = 'مستخدم #' . (int) $row['user_id'];
                                    }
                                    $entityTypeValue = trim((string) ($row['entity_type'] ?? ''));
                                    $entityIdValue = trim((string) ($row['entity_id'] ?? ''));
                                    $requestIdValue = trim((string) ($row['request_id'] ?? ''));
                                    $detailsJson = [];
                                    if (isset($row['reason'])) {
                                        $detailsJson['reason'] = audit_report_json_value($row['reason']);
                                    }
                                    if (isset($row['before_data'])) {
                                        $detailsJson['before'] = audit_report_json_value($row['before_data']);
                                    }
                                    if (isset($row['after_data'])) {
                                        $detailsJson['after'] = audit_report_json_value($row['after_data']);
                                    }
                                    $entityUrl = audit_report_entity_url_from_row($row, $entityTypeValue, $entityIdValue);
                                ?>
                                <tr data-request-id="<?php echo htmlspecialchars($requestIdValue); ?>" data-entity-type="<?php echo htmlspecialchars($entityTypeValue); ?>" data-entity-id="<?php echo htmlspecialchars($entityIdValue); ?>">
                                    <td><?php echo htmlspecialchars((string) $row['created_at']); ?></td>
                                    <td><?php echo htmlspecialchars($userName); ?></td>
                                    <td><?php echo htmlspecialchars(audit_report_label((string) $row['action'])); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['module'] ?? '-')); ?></td>
                                    <td><?php echo htmlspecialchars($entityTypeValue !== '' ? $entityTypeValue : '-'); ?></td>
                                    <td><?php echo htmlspecialchars($requestIdValue !== '' ? $requestIdValue : '-'); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($row['description'] ?? '-')); ?></td>
                                    <td>
                                        <details>
                                            <summary>عرض التفاصيل</summary>
                                            <div class="mt-3">
                                                <div class="mb-2"><strong>السبب:</strong> <?php echo htmlspecialchars((string) ($detailsJson['reason'] ?? '-')); ?></div>
                                                <?php if (array_key_exists('before', $detailsJson)): ?>
                                                    <div class="mb-2">
                                                        <strong>قبل:</strong>
                                                        <div class="text-muted small"><?php echo htmlspecialchars(audit_report_excerpt((string) $detailsJson['before'])); ?></div>
                                                    </div>
                                                <?php endif; ?>
                                                <?php if (array_key_exists('after', $detailsJson)): ?>
                                                    <div>
                                                        <strong>بعد:</strong>
                                                        <div class="text-muted small"><?php echo htmlspecialchars(audit_report_excerpt((string) $detailsJson['after'])); ?></div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </details>
                                    </td>
                                    <td>
                                        <?php if ($entityUrl !== null): ?>
                                            <a class="btn btn-sm btn-outline-primary" href="<?php echo htmlspecialchars($entityUrl); ?>" target="_blank">فتح الأصل</a>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <div class="text-center text-muted small mt-3">عرض <?php echo number_format((int) $visibleRowsCount); ?> من <?php echo number_format((int) $totalRows); ?> سجل في هذه الصفحة.</div>
                <script>
                document.addEventListener('click', (event) => {
                    const toggleButton = event.target.closest('[data-toggle-details]');
                    if (toggleButton) {
                        const detailsElements = document.querySelectorAll('.table details');
                        const shouldOpen = Array.from(detailsElements).some((details) => !details.open);
                        detailsElements.forEach((details) => {
                            details.open = shouldOpen;
                        });
                        toggleButton.textContent = shouldOpen ? 'إغلاق الكل' : 'فتح الكل';
                        return;
                    }

                    const button = event.target.closest('[data-copy-value]');
                    if (!button) {
                        return;
                    }

                    const value = button.getAttribute('data-copy-value') || '';
                    if (!value) {
                        return;
                    }

                    (async () => {
                        try {
                            await navigator.clipboard.writeText(value);
                            const original = button.textContent;
                            button.textContent = 'تم النسخ';
                            setTimeout(() => {
                                button.textContent = original;
                            }, 1200);
                        } catch (error) {
                            console.warn('Copy failed', error);
                        }
                    })();
                });
                </script>
                <?php
                $paginationParams = [
                    'date_from' => $filters['date_from'],
                    'date_to' => $filters['date_to'],
                    'user_id' => $filters['user_id'] > 0 ? $filters['user_id'] : '',
                    'action' => $filters['action'],
                    'module' => $filters['module'],
                    'entity_type' => $filters['entity_type'],
                    'entity_id' => $filters['entity_id'] > 0 ? $filters['entity_id'] : '',
                    'request_id' => $filters['request_id'],
                    'search' => $filters['search'],
                    'has_details' => $filters['has_details'] > 0 ? 1 : '',
                    'no_details' => $filters['no_details'] > 0 ? 1 : '',
                    'per_page' => $filters['per_page'],
                ];
                echo paginate($totalRows, $perPage, $page, 'audit.php?' . http_build_query($paginationParams));
                ?>
            </div>
        </div>
    <?php else: ?>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center text-muted py-5">لا توجد سجلات مطابقة للفلاتر الحالية.</div>
        </div>
    <?php endif; ?>
</div>
