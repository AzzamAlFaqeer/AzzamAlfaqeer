<?php

function is_report_print_mode(): bool
{
    return isset($_GET['print']) && (string) $_GET['print'] === '1';
}

function is_report_pdf_mode(): bool
{
    return isset($_GET['pdf']) && (string) $_GET['pdf'] === '1';
}

function report_print_resolve_options(array $options = []): array
{
    $compact = (bool) ($options['compact'] ?? false);

    return [
        'compact' => $compact,
        'show_toolbar' => array_key_exists('show_toolbar', $options) ? (bool) $options['show_toolbar'] : true,
        'show_brand_header' => array_key_exists('show_brand_header', $options) ? (bool) $options['show_brand_header'] : true,
        'show_print_header' => array_key_exists('show_print_header', $options) ? (bool) $options['show_print_header'] : true,
        'show_contact' => (bool) ($options['show_contact'] ?? false),
        'page_size' => trim((string) ($options['page_size'] ?? 'A4')) ?: 'A4',
        'page_orientation' => in_array(($options['page_orientation'] ?? 'portrait'), ['portrait', 'landscape'], true)
            ? (string) $options['page_orientation']
            : 'portrait',
        'page_margin' => trim((string) ($options['page_margin'] ?? ($compact ? '5mm' : '12mm'))) ?: '12mm',
        'body_class' => trim((string) ($options['body_class'] ?? '')),
        'credit_text' => trim((string) ($options['credit_text'] ?? 'طھظ… ط¥ظ†ط´ط§ط، ظ‡ط°ط§ ط§ظ„طھظ‚ط±ظٹط± ط¨ظˆط§ط³ط·ط© ظ†ط¸ط§ظ… ط¥ط¯ط§ط±ط© ظ…ط­ظ„ ط§ظ„طھظ„ظ…ظٹط¹')),
        'default_font' => trim((string) ($options['default_font'] ?? 'DejaVu Sans')) ?: 'DejaVu Sans',
        'pdf_filename' => trim((string) ($options['pdf_filename'] ?? '')),
        'auto_print' => array_key_exists('auto_print', $options) ? (bool) $options['auto_print'] : true,
        'show_pdf_error_notice' => array_key_exists('show_pdf_error_notice', $options) ? (bool) $options['show_pdf_error_notice'] : true,
    ];
}

function report_print_escape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function report_print_text(string $text): string
{
    $decoded = json_decode('"' . $text . '"', true);
    return $decoded !== null ? $decoded : $text;
}

function report_print_clean_text(string $text, array $blockedKeywords = []): string
{
    $text = trim((string) $text);
    if ($text === '') {
        return '';
    }

    $blockedKeywords = $blockedKeywords !== [] ? $blockedKeywords : [
        'طھط¹ظ„ظٹظ…ط§طھ',
        'ظ…ظ„ط§ط­ط¸ط© ط¯ط§ط®ظ„ظٹط©',
        'ظٹظڈط±ط§ط¬ط¹ ظ…ظ† ظ‚ط¨ظ„',
        'ظƒظˆط¯ ط§ظ„ط®ط·ط£',
        'debug',
        'admin-only',
        'internal note',
        'system note',
    ];

    $lines = preg_split('/\R/u', $text) ?: [$text];
    $kept = [];

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') {
            continue;
        }

        $skip = false;
        foreach ($blockedKeywords as $keyword) {
            $contains = function_exists('mb_stripos')
                ? mb_stripos($line, (string) $keyword)
                : stripos($line, (string) $keyword);
            if ($keyword !== '' && $contains !== false) {
                $skip = true;
                break;
            }
        }

        if (!$skip) {
            $kept[] = $line;
        }
    }

    return trim(implode("\n", $kept));
}

function institution_profile(): array
{
    static $profile = null;

    if ($profile !== null) {
        return $profile;
    }

    $profile = [
        'shop_name_ar' => 'ط§ط³ظ… ط§ظ„ظ…ط¤ط³ط³ط©',
        'shop_name_en' => 'Institution Name',
        'address_ar' => '',
        'address_en' => '',
        'phone' => '',
        'email' => '',
        'commercial_register' => '',
        'tax_number' => '',
        'logo_path' => '',
    ];

    global $pdo;
    if (!isset($pdo) || !($pdo instanceof PDO)) {
        return $profile;
    }

    try {
        $tenantId = function_exists('current_tenant_id') ? current_tenant_id() : 1;
        $hasTenantColumn = function_exists('tenant_column_exists')
            ? tenant_column_exists($pdo, 'institution_settings', 'tenant_id')
            : false;

        $selectColumns = ['shop_name_ar', 'shop_name_en', 'address_ar', 'address_en', 'logo_path'];
        foreach (['phone', 'email', 'commercial_register', 'tax_number'] as $optionalColumn) {
            if (function_exists('tenant_column_exists') && tenant_column_exists($pdo, 'institution_settings', $optionalColumn)) {
                $selectColumns[] = $optionalColumn;
            }
        }

        $sql = 'SELECT ' . implode(', ', $selectColumns) . ' FROM institution_settings';
        if ($hasTenantColumn) {
            $sql .= ' WHERE tenant_id = ?';
            $stmt = $pdo->prepare($sql . ' ORDER BY id ASC LIMIT 1');
            $stmt->execute([$tenantId]);
        } else {
            $stmt = $pdo->query($sql . ' ORDER BY id ASC LIMIT 1');
        }

        $row = $stmt->fetch();
        if ($row) {
            $profile = array_merge($profile, $row);
        }

        if ((trim((string) $profile['shop_name_ar']) === '' || trim((string) $profile['shop_name_en']) === '')
            && function_exists('tenant_table_exists') && tenant_table_exists($pdo, 'tenants')) {
            $tenantStmt = $pdo->prepare('SELECT name FROM tenants WHERE id = ? LIMIT 1');
            $tenantStmt->execute([$tenantId]);
            $tenantName = (string) ($tenantStmt->fetchColumn() ?: '');
            if ($tenantName !== '') {
                if (trim((string) $profile['shop_name_ar']) === '') {
                    $profile['shop_name_ar'] = $tenantName;
                }
                if (trim((string) $profile['shop_name_en']) === '') {
                    $profile['shop_name_en'] = $tenantName;
                }
            }
        }

        if (trim((string) $profile['shop_name_en']) === '') {
            $profile['shop_name_en'] = (string) $profile['shop_name_ar'];
        }
    } catch (Throwable $e) {
        return $profile;
    }

    return $profile;
}

function institution_logo_url(?string $logoPath): string
{
    $logoPath = trim((string) $logoPath);
    if ($logoPath === '') {
        return '';
    }

    $baseUrl = function_exists('app_base_url') ? app_base_url() : '/car_detailing_system';
    $logoPath = ltrim(str_replace('\\', '/', $logoPath), '/');

    return $baseUrl . '/' . $logoPath;
}

function report_print_url(array $overrides = []): string
{
    $query = array_merge($_GET, ['print' => '1'], $overrides);

    if (!array_key_exists('pdf', $overrides) && !isset($_GET['pdf'])) {
        unset($query['pdf']);
    }

    foreach ($query as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        }
    }

    $scriptName = basename($_SERVER['PHP_SELF'] ?? '');
    $queryString = http_build_query($query);

    return $scriptName . ($queryString !== '' ? '?' . $queryString : '');
}

function render_report_print_header(string $title, string $subtitle = '', array $options = []): void
{
    $layout = report_print_resolve_options($options);

    if (is_report_pdf_mode() && ob_get_level() === 0) {
        ob_start();
    }

    $institution = institution_profile();
    $logoUrl = institution_logo_url($institution['logo_path'] ?? '');
    $contactItems = [];
    if ($layout['show_contact']) {
        if (trim((string) ($institution['phone'] ?? '')) !== '') {
            $contactItems[] = 'ط§ظ„ظ‡ط§طھظپ: ' . trim((string) $institution['phone']);
        }
        if (trim((string) ($institution['email'] ?? '')) !== '') {
            $contactItems[] = 'ط§ظ„ط¨ط±ظٹط¯: ' . trim((string) $institution['email']);
        }
        if (trim((string) ($institution['commercial_register'] ?? '')) !== '') {
            $contactItems[] = 'ط§ظ„ط³ط¬ظ„ ط§ظ„طھط¬ط§ط±ظٹ: ' . trim((string) $institution['commercial_register']);
        }
        if (trim((string) ($institution['tax_number'] ?? '')) !== '') {
            $contactItems[] = 'ط§ظ„ط±ظ‚ظ… ط§ظ„ط¶ط±ظٹط¨ظٹ: ' . trim((string) $institution['tax_number']);
        }
    }

    $bodyClass = trim('report-page ' . ($layout['compact'] ? 'report-page--compact ' : '') . $layout['body_class']);
    ?>
    <!DOCTYPE html>
    <html lang="ar" dir="rtl">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo report_print_escape($title); ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800&display=swap" rel="stylesheet">
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
        <style>
            @page { size: <?php echo report_print_escape($layout['page_size'] . ' ' . $layout['page_orientation']); ?>; margin: <?php echo report_print_escape($layout['page_margin']); ?>; }
            body { font-family: 'Tajawal', sans-serif; background: #fff; color: #111827; }
            .print-shell { max-width: 1000px; margin: 0 auto; padding: 16px 20px 22px; }
            .print-toolbar { display: flex; gap: 12px; justify-content: flex-end; margin-bottom: 16px; }
            .institution-header { display: flex; direction: ltr; align-items: stretch; justify-content: space-between; gap: 18px; border-bottom: 2px solid #e5e7eb; padding-bottom: 16px; margin-bottom: 16px; }
            .institution-col { min-height: 112px; display: flex; flex-direction: column; justify-content: flex-start; flex: 0 0 38%; max-width: 38%; }
            .institution-col--ar { text-align: right; direction: rtl; align-items: flex-end; }
            .institution-col--en { text-align: left; direction: ltr; align-items: flex-start; }
            .institution-col--logo { flex: 0 0 24%; max-width: 24%; align-items: center; justify-content: center; text-align: center; }
            .institution-name { font-size: 24px; font-weight: 800; line-height: 1.3; margin-bottom: 8px; }
            .institution-address { color: #4b5563; font-size: 14px; line-height: 1.8; white-space: pre-line; word-break: break-word; width: 100%; }
            .institution-logo { display: flex; align-items: center; justify-content: center; min-height: 112px; width: 100%; }
            .institution-logo img { max-width: 145px; max-height: 112px; width: auto; height: auto; object-fit: contain; }
            .institution-logo--placeholder { width: 120px; height: 90px; border: 1px dashed #cbd5e1; border-radius: 12px; color: #94a3b8; font-size: 13px; display: flex; align-items: center; justify-content: center; text-align: center; padding: 8px; }
            .institution-contact { display: flex; flex-wrap: wrap; gap: 8px; justify-content: center; margin: -2px 0 16px; }
            .institution-contact__item { border: 1px solid #dce6f0; border-radius: 999px; background: #f8fbfd; color: #475569; font-size: 12px; padding: 6px 12px; }
            .print-header { padding-bottom: 8px; margin-bottom: 14px; }
            .print-title { font-size: 28px; font-weight: 800; margin: 0 0 6px; }
            .print-subtitle { color: #6b7280; margin: 0; }
            .print-meta { color: #4b5563; font-size: 14px; margin-top: 8px; }
            .print-credit { margin-top: 16px; text-align: center; color: #7b8794; font-size: 10px; line-height: 1.7; }
            .card { break-inside: avoid; }

            .report-doc,
            .report-pro { color: #14213d; }

            .report-doc__hero,
            .report-pro__hero { border: 1px solid #d8e2ef; border-radius: 22px; overflow: hidden; margin-bottom: 18px; background: linear-gradient(135deg, #1E1F35 0%, #5A6DB5 58%, #eef6fb 58%, #f8fbfd 100%); }
            .report-doc__hero-inner,
            .report-pro__hero-inner { display: grid; grid-template-columns: 1.15fr .85fr; }
            .report-doc__hero-main,
            .report-pro__hero-main { padding: 22px 24px; color: #fff; }
            .report-doc__hero-side,
            .report-pro__hero-side { padding: 22px; display: flex; flex-direction: column; justify-content: space-between; }
            .report-doc__eyebrow,
            .report-pro__eyebrow { display: inline-flex; align-items: center; gap: 8px; background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.22); border-radius: 999px; padding: 6px 12px; font-size: 12px; font-weight: 700; margin-bottom: 14px; }
            .report-doc__hero-title,
            .report-pro__hero-title { font-size: 31px; font-weight: 800; margin: 0 0 10px; }
            .report-doc__hero-copy,
            .report-pro__hero-copy { margin: 0; line-height: 1.9; color: rgba(255,255,255,.92); font-size: 14px; }
            .report-doc__side-card,
            .report-pro__side-card { background: rgba(255,255,255,.92); border: 1px solid #d9e7f1; border-radius: 18px; padding: 14px 16px; margin-bottom: 12px; }
            .report-doc__side-card:last-child,
            .report-pro__side-card:last-child { margin-bottom: 0; }
            .report-doc__side-label,
            .report-pro__side-label { color: #607087; font-size: 12px; margin-bottom: 6px; }
            .report-doc__side-value,
            .report-pro__side-value { font-size: 19px; font-weight: 800; color: #14213d; }
            .report-doc__stats,
            .report-pro__stats { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 18px; }
            .report-doc__stat,
            .report-pro__stat { border: 1px solid #dde7f2; border-radius: 18px; background: #fff; padding: 14px 16px; min-height: 108px; }
            .report-doc__stat-label,
            .report-pro__stat-label { color: #607087; font-size: 12px; margin-bottom: 10px; }
            .report-doc__stat-value,
            .report-pro__stat-value { font-size: 24px; font-weight: 800; color: #14213d; }
            .report-doc__stat-value--danger,
            .report-pro__stat-value--danger { color: #b42318; }
            .report-doc__stat-sub,
            .report-pro__stat-sub { margin-top: 8px; color: #6b7d93; font-size: 12px; }
            .report-doc__section,
            .report-pro__section { border: 1px solid #dde7f2; border-radius: 20px; background: #fff; overflow: hidden; margin-bottom: 16px; break-inside: avoid; }
            .report-doc__section-head,
            .report-pro__section-head { padding: 14px 18px; background: linear-gradient(180deg, #f8fbfd 0%, #eef4f8 100%); border-bottom: 1px solid #dde7f2; display: flex; align-items: center; justify-content: space-between; gap: 12px; }
            .report-doc__section-title,
            .report-pro__section-title { font-size: 17px; font-weight: 800; margin: 0; }
            .report-doc__section-hint,
            .report-pro__section-hint { color: #6c7b8e; font-size: 12px; }
            .report-doc__body,
            .report-pro__body { padding: 12px 14px 16px; }
            .report-doc__grid,
            .report-pro__grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px 14px; }
            .report-doc__meta,
            .report-pro__meta { border: 1px solid #e2eaf2; border-radius: 16px; padding: 12px 14px; background: #f9fbfd; }
            .report-doc__meta-label,
            .report-pro__meta-label { color: #607087; font-size: 12px; margin-bottom: 6px; }
            .report-doc__meta-value,
            .report-pro__meta-value { color: #14213d; font-size: 15px; font-weight: 700; line-height: 1.8; }
            .report-doc__table-wrap,
            .report-pro__table-wrap { padding: 10px 12px 14px; }
            .report-doc__table,
            .report-pro__table { width: 100%; border-collapse: separate; border-spacing: 0; font-size: 12.5px; }
            .report-doc__table thead th,
            .report-pro__table thead th { background: #5A6DB5; color: #fff; padding: 10px 8px; font-weight: 700; border: 0; white-space: nowrap; }
            .report-doc__table thead th:first-child,
            .report-pro__table thead th:first-child { border-top-right-radius: 12px; }
            .report-doc__table thead th:last-child,
            .report-pro__table thead th:last-child { border-top-left-radius: 12px; }
            .report-doc__table tbody td, .report-doc__table tfoot td, .report-doc__table tfoot th,
            .report-pro__table tbody td, .report-pro__table tfoot td, .report-pro__table tfoot th { padding: 9px 8px; border-bottom: 1px solid #e8eef5; vertical-align: middle; }
            .report-doc__table tbody tr:nth-child(even) td,
            .report-pro__table tbody tr:nth-child(even) td { background: #fafcfe; }
            .report-doc__table tfoot th, .report-doc__table tfoot td,
            .report-pro__table tfoot th, .report-pro__table tfoot td { background: #f5f8fb; font-weight: 800; }
            .report-doc__note,
            .report-pro__note { border: 1px dashed #b8cadf; border-radius: 18px; padding: 14px 16px; background: #fbfdff; color: #455468; line-height: 1.9; font-size: 13px; }
            .report-doc__signatures,
            .report-pro__signatures { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; margin-top: 16px; }
            .report-doc__signature,
            .report-pro__signature { border: 1px solid #dde7f2; border-radius: 18px; background: #fff; min-height: 136px; display: flex; align-items: center; justify-content: center; flex-direction: column; }
            .report-doc__signature-label,
            .report-pro__signature-label { color: #64748b; margin-bottom: 46px; }
            .is-danger { color: #b42318; font-weight: 800; }
            .is-good { color: #027a48; font-weight: 800; }
            .page-break-before { page-break-before: always; }
            .internal-note,
            .debug-info,
            .admin-only,
            .system-note,
            [data-print-role="internal"],
            [data-print-hide="1"] { display: none !important; }
            .report-page--compact .print-shell { max-width: 900px; padding: 10px 12px 14px; }
            .report-page--compact .institution-header { padding-bottom: 10px; margin-bottom: 10px; }
            .report-page--compact .institution-col { min-height: 84px; }
            .report-page--compact .institution-name { font-size: 20px; margin-bottom: 4px; }
            .report-page--compact .institution-address { font-size: 12px; line-height: 1.55; }
            .report-page--compact .institution-logo { min-height: 84px; }
            .report-page--compact .institution-logo img { max-width: 110px; max-height: 78px; }
            .report-page--compact .institution-contact { margin-bottom: 10px; gap: 6px; }
            .report-page--compact .institution-contact__item { font-size: 11px; padding: 5px 10px; }
            .report-page--compact .print-header { padding-bottom: 4px; margin-bottom: 8px; }
            .report-page--compact .print-title { font-size: 22px; margin-bottom: 4px; }
            .report-page--compact .print-subtitle { font-size: 13px; }
            .report-page--compact .print-meta { font-size: 12px; }
            .report-page--compact .report-doc__hero,
            .report-page--compact .report-pro__hero { margin-bottom: 10px; border-radius: 16px; }
            .report-page--compact .report-doc__hero-main,
            .report-page--compact .report-pro__hero-main { padding: 14px 16px; }
            .report-page--compact .report-doc__hero-side,
            .report-page--compact .report-pro__hero-side { padding: 14px; }
            .report-page--compact .report-doc__hero-title,
            .report-page--compact .report-pro__hero-title { font-size: 22px; margin-bottom: 6px; }
            .report-page--compact .report-doc__hero-copy,
            .report-page--compact .report-pro__hero-copy { font-size: 12px; line-height: 1.55; }
            .report-page--compact .report-doc__stats,
            .report-page--compact .report-pro__stats { gap: 8px; margin-bottom: 10px; }
            .report-page--compact .report-doc__stat,
            .report-page--compact .report-pro__stat { padding: 10px 12px; min-height: 82px; border-radius: 14px; }
            .report-page--compact .report-doc__stat-value,
            .report-page--compact .report-pro__stat-value { font-size: 20px; }
            .report-page--compact .report-doc__section,
            .report-page--compact .report-pro__section { margin-bottom: 10px; border-radius: 16px; }
            .report-page--compact .report-doc__section-head,
            .report-page--compact .report-pro__section-head { padding: 10px 12px; }
            .report-page--compact .report-doc__section-title,
            .report-page--compact .report-pro__section-title { font-size: 15px; }
            .report-page--compact .report-doc__body,
            .report-page--compact .report-pro__body { padding: 8px 10px 10px; }
            .report-page--compact .report-doc__grid,
            .report-page--compact .report-pro__grid { gap: 8px 10px; }
            .report-page--compact .report-doc__meta,
            .report-page--compact .report-pro__meta { padding: 9px 10px; border-radius: 12px; }
            .report-page--compact .report-doc__meta-value,
            .report-page--compact .report-pro__meta-value { font-size: 13px; line-height: 1.55; }
            .report-page--compact .report-doc__table-wrap,
            .report-page--compact .report-pro__table-wrap { padding: 6px 8px 8px; }
            .report-page--compact .report-doc__table,
            .report-page--compact .report-pro__table { font-size: 10.5px; }
            .report-page--compact .report-doc__table thead th,
            .report-page--compact .report-pro__table thead th { padding: 7px 6px; }
            .report-page--compact .report-doc__table tbody td,
            .report-page--compact .report-doc__table tfoot td,
            .report-page--compact .report-doc__table tfoot th,
            .report-page--compact .report-pro__table tbody td,
            .report-page--compact .report-pro__table tfoot td,
            .report-page--compact .report-pro__table tfoot th { padding: 6px 6px; }
            .report-page--compact .report-doc__note,
            .report-page--compact .report-pro__note { padding: 10px 12px; font-size: 12px; line-height: 1.65; }
            .report-page--compact .report-doc__signatures,
            .report-page--compact .report-pro__signatures { gap: 10px; margin-top: 10px; }
            .report-page--compact .report-doc__signature,
            .report-page--compact .report-pro__signature { min-height: 96px; }
            .report-page--compact .report-doc__signature-label,
            .report-page--compact .report-pro__signature-label { margin-bottom: 28px; }
            @media print {
                .print-toolbar { display: none !important; }
                .print-shell { max-width: 100%; padding: 0; }
                .card, .table-responsive, .report-doc__section, .report-doc__stat, .report-doc__side-card, .report-doc__signature, .report-doc__hero,
                .report-pro__section, .report-pro__stat, .report-pro__side-card, .report-pro__signature, .report-pro__hero { box-shadow: none !important; }
                body { zoom: 0.95; }
                .report-page--compact { zoom: 0.92; }
                .institution-header { display: flex !important; width: 100% !important; direction: ltr !important; align-items: stretch !important; justify-content: space-between !important; gap: 18px !important; }
                .institution-col { flex: 0 0 38% !important; max-width: 38% !important; min-height: 112px !important; }
                .institution-col--logo { flex: 0 0 24% !important; max-width: 24% !important; }
                .institution-logo { display: flex !important; text-align: center !important; min-height: 112px !important; }
                .institution-logo img { display: inline-block !important; }
                .report-doc__table thead, .report-pro__table thead { display: table-header-group; }
                .report-doc__table tr, .report-doc__section, .report-doc__stats, .report-doc__note,
                .report-pro__table tr, .report-pro__section, .report-pro__stats, .report-pro__note { break-inside: avoid; }
                .report-page--compact .institution-header { gap: 10px !important; }
                .report-page--compact .institution-col { min-height: 76px !important; }
                .report-page--compact .institution-logo { min-height: 76px !important; }
                .report-page--compact .institution-logo img { max-width: 96px !important; max-height: 68px !important; }
                .report-page--compact .print-title { font-size: 18px !important; }
                .report-page--compact .report-doc__hero,
                .report-page--compact .report-pro__hero { margin-bottom: 8px !important; }
            }
            @media (max-width: 768px) {
                .institution-header { display: block; }
                .institution-col, .institution-col--logo { max-width: 100% !important; width: 100% !important; margin-bottom: 16px; text-align: center !important; align-items: center !important; }
                .institution-col--ar, .institution-col--en, .institution-logo { text-align: center; justify-content: center; }
                .report-doc__hero-inner, .report-pro__hero-inner,
                .report-doc__stats, .report-pro__stats,
                .report-doc__grid, .report-pro__grid,
                .report-doc__signatures, .report-pro__signatures { grid-template-columns: 1fr; }
            }
        </style>
    </head>
    <body class="<?php echo report_print_escape($bodyClass); ?>">
        <div class="print-shell">
            <?php if ($layout['show_toolbar']): ?>
                <div class="print-toolbar">
                    <button type="button" class="btn btn-outline-secondary" onclick="window.close()">ط¥ط؛ظ„ط§ظ‚</button>
                    <button type="button" class="btn btn-success" onclick="window.print()">ط·ط¨ط§ط¹ط© ط§ظ„ط¢ظ†</button>
                </div>
            <?php endif; ?>

            <?php if ($layout['show_brand_header']): ?>
                <div class="institution-header">
                    <div class="institution-col institution-col--en">
                        <div class="institution-name"><?php echo report_print_escape($institution['shop_name_en'] ?? ''); ?></div>
                        <div class="institution-address"><?php echo nl2br(report_print_escape($institution['address_en'] ?? '')); ?></div>
                    </div>
                    <div class="institution-col institution-col--logo">
                        <div class="institution-logo">
                            <?php if ($logoUrl !== ''): ?>
                                <img src="<?php echo report_print_escape($logoUrl); ?>" alt="Logo">
                            <?php else: ?>
                                <div class="institution-logo--placeholder">ط´ط¹ط§ط± ط§ظ„ظ…ط¤ط³ط³ط©</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="institution-col institution-col--ar">
                        <div class="institution-name"><?php echo report_print_escape($institution['shop_name_ar'] ?? ''); ?></div>
                        <div class="institution-address"><?php echo nl2br(report_print_escape($institution['address_ar'] ?? '')); ?></div>
                    </div>
                </div>
                <?php if ($contactItems !== []): ?>
                    <div class="institution-contact">
                        <?php foreach ($contactItems as $contactItem): ?>
                            <div class="institution-contact__item"><?php echo report_print_escape($contactItem); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($layout['show_print_header']): ?>
                <div class="print-header">
                    <h1 class="print-title"><?php echo report_print_escape($title); ?></h1>
                    <?php if ($subtitle !== ''): ?>
                        <p class="print-subtitle"><?php echo report_print_escape($subtitle); ?></p>
                    <?php endif; ?>
                    <div class="print-meta">طھط§ط±ظٹط® ط§ظ„ط·ط¨ط§ط¹ط©: <?php echo date('Y-m-d H:i'); ?></div>
                </div>
            <?php endif; ?>
    <?php
}

function render_report_print_footer(bool $autoPrint = true, array $options = []): void
{
    $layout = report_print_resolve_options($options);
    $autoPrint = $autoPrint && $layout['auto_print'];
    ?>
        <?php if ($layout['credit_text'] !== ''): ?>
            <div class="print-credit"><?php echo report_print_escape($layout['credit_text']); ?></div>
        <?php endif; ?>
        </div>
        <?php if ($autoPrint && !is_report_pdf_mode()): ?>
            <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 300);
            });
            </script>
        <?php endif; ?>
    </body>
    </html>
    <?php

    if (!is_report_pdf_mode()) {
        return;
    }

    $html = ob_get_clean();
    $html = preg_replace('/^\xEF\xBB\xBF/', '', (string) $html) ?? (string) $html;
    $html = preg_replace('~<link\b[^>]*>~i', '', $html) ?? $html;
    $html = preg_replace('~<script\b[^>]*>.*?</script>~is', '', $html) ?? $html;

    $autoloadPath = dirname(__DIR__) . '/vendor/autoload.php';
    if (!is_file($autoloadPath)) {
        echo $html;
        return;
    }

    require_once $autoloadPath;

    $pdfOptions = new \Dompdf\Options();
    $pdfOptions->set('isRemoteEnabled', true);
    $pdfOptions->set('isHtml5ParserEnabled', true);
    $pdfOptions->set('defaultFont', $layout['default_font']);

    try {
        $dompdf = new \Dompdf\Dompdf($pdfOptions);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($layout['page_size'], $layout['page_orientation']);
        $dompdf->render();

        $fileName = $layout['pdf_filename'] !== '' ? $layout['pdf_filename'] : 'report-' . date('Ymd-His') . '.pdf';
        if (!headers_sent()) {
            $dompdf->stream($fileName, ['Attachment' => false]);
        } else {
            echo $html;
        }
        exit;
    } catch (Throwable $e) {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=UTF-8');
        }
        echo $html;
        if ($layout['show_pdf_error_notice']) {
            echo '<div style="max-width:1000px;margin:16px auto 0;padding:12px 16px;border:1px solid #efc2c2;border-radius:12px;background:#fff5f5;color:#842029;font-family:Cairo, sans-serif;">';
            echo 'تعذر إنشاء ملف PDF تلقائيًا، لذلك تم عرض نسخة HTML قابلة للطباعة بدلًا من ظهور خطأ.';
            echo '</div>';
        }
        exit;
    }
}

function render_report_stat(string $label, string $value, string $sub = '', bool $danger = false, string $class = 'report-doc'): void
{
    ?>
    <div class="<?php echo report_print_escape($class); ?>__stat">
        <div class="<?php echo report_print_escape($class); ?>__stat-label"><?php echo report_print_escape($label); ?></div>
        <div class="<?php echo report_print_escape($class); ?>__stat-value <?php echo $danger ? report_print_escape($class) . '__stat-value--danger' : ''; ?>"><?php echo $value; ?></div>
        <?php if ($sub !== ''): ?>
            <div class="<?php echo report_print_escape($class); ?>__stat-sub"><?php echo report_print_escape($sub); ?></div>
        <?php endif; ?>
    </div>
    <?php
}

function render_report_meta_card(string $label, string $value, string $class = 'report-doc'): void
{
    ?>
    <div class="<?php echo report_print_escape($class); ?>__meta">
        <div class="<?php echo report_print_escape($class); ?>__meta-label"><?php echo report_print_escape($label); ?></div>
        <div class="<?php echo report_print_escape($class); ?>__meta-value"><?php echo $value; ?></div>
    </div>
    <?php
}

function render_report_note(string $note, string $class = 'report-doc'): void
{
    ?>
    <div class="<?php echo report_print_escape($class); ?>__note"><?php echo $note; ?></div>
    <?php
}

function render_report_signatures(array $signatures, string $class = 'report-doc'): void
{
    if ($signatures === []) {
        return;
    }
    ?>
    <div class="<?php echo report_print_escape($class); ?>__signatures">
        <?php foreach ($signatures as $signature): ?>
            <div class="<?php echo report_print_escape($class); ?>__signature">
                <div class="<?php echo report_print_escape($class); ?>__signature-label"><?php echo report_print_escape((string) ($signature['label'] ?? '')); ?></div>
                <div><?php echo report_print_escape((string) ($signature['value'] ?? '............................')); ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php
}

function render_report_hero(string $eyebrow, string $title, string $copy, array $sideCards = [], string $class = 'report-doc'): void
{
    ?>
    <section class="<?php echo report_print_escape($class); ?>__hero">
        <div class="<?php echo report_print_escape($class); ?>__hero-inner">
            <div class="<?php echo report_print_escape($class); ?>__hero-main">
                <?php if ($eyebrow !== ''): ?>
                    <div class="<?php echo report_print_escape($class); ?>__eyebrow"><?php echo report_print_escape($eyebrow); ?></div>
                <?php endif; ?>
                <h2 class="<?php echo report_print_escape($class); ?>__hero-title"><?php echo report_print_escape($title); ?></h2>
                <p class="<?php echo report_print_escape($class); ?>__hero-copy"><?php echo report_print_escape($copy); ?></p>
            </div>
            <div class="<?php echo report_print_escape($class); ?>__hero-side">
                <?php foreach ($sideCards as $card): ?>
                    <div class="<?php echo report_print_escape($class); ?>__side-card">
                        <div class="<?php echo report_print_escape($class); ?>__side-label"><?php echo report_print_escape((string) ($card['label'] ?? '')); ?></div>
                        <div class="<?php echo report_print_escape($class); ?>__side-value" style="<?php echo report_print_escape((string) ($card['style'] ?? '')); ?>"><?php echo $card['value'] ?? ''; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php
}

function render_report_section(string $title, string $hint, string $bodyHtml, string $class = 'report-doc'): void
{
    ?>
    <section class="<?php echo report_print_escape($class); ?>__section">
        <div class="<?php echo report_print_escape($class); ?>__section-head">
            <h3 class="<?php echo report_print_escape($class); ?>__section-title"><?php echo report_print_escape($title); ?></h3>
            <?php if ($hint !== ''): ?>
                <div class="<?php echo report_print_escape($class); ?>__section-hint"><?php echo report_print_escape($hint); ?></div>
            <?php endif; ?>
        </div>
        <div class="<?php echo report_print_escape($class); ?>__body">
            <?php echo $bodyHtml; ?>
        </div>
    </section>
    <?php
}

function render_report_table(array $headers, array $rows, callable $rowRenderer, string $class = 'report-doc'): void
{
    ?>
    <div class="<?php echo report_print_escape($class); ?>__table-wrap">
        <?php if ($rows): ?>
            <table class="<?php echo report_print_escape($class); ?>__table">
                <thead>
                    <tr>
                        <?php foreach ($headers as $header): ?>
                            <th><?php echo report_print_escape((string) $header); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php $rowRenderer($row); ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <div class="<?php echo report_print_escape($class); ?>__note">ظ„ط§ طھظˆط¬ط¯ ط¨ظٹط§ظ†ط§طھ ظ„ظ„ط¹ط±ط¶ ظپظٹ ظ‡ط°ط§ ط§ظ„ظ‚ط³ظ….</div>
        <?php endif; ?>
    </div>
    <?php
}

