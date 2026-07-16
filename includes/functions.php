<?php
function format_date_ar($date, $format = 'Y-m-d') {
    $english_months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $arabic_months = ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'];

    $timestamp = strtotime($date);
    $formatted = date($format, $timestamp);

    return str_replace(
        $english_months,
        $arabic_months,
        $formatted
    );
}
function format_datetime_ar($datetime) {
    return format_date_ar($datetime, 'Y-m-d H:i');
}
function format_currency($amount, $currency = 'ر.س') {
    return number_format($amount, 2, '.', ',') . ' ' . $currency;
}

function get_currency_settings($context = null, ?int $tenantId = null) {
    static $cache = [];

    $pdo = null;
    if ($context instanceof PDO) {
        $pdo = $context;
    } elseif (is_int($context) || (is_string($context) && ctype_digit($context))) {
        $tenantId = (int) $context;
    }

    if ($tenantId === null) {
        $tenantId = function_exists('current_tenant_id') ? current_tenant_id() : 0;
    }

    $cacheKey = 'tenant:' . max(0, $tenantId);
    if (array_key_exists($cacheKey, $cache)) {
        return $cache[$cacheKey];
    }

    $code = 'SAR';
    $symbol = 'ر.س';

    if ($pdo === null && isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        $pdo = $GLOBALS['pdo'];
    }

    if ($pdo instanceof PDO && $tenantId > 0) {
        try {
            $stmt = $pdo->prepare("
                SELECT currency_code, currency_symbol
                FROM institution_settings
                WHERE tenant_id = ?
                LIMIT 1
            ");
            $stmt->execute([$tenantId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $code = (string) ($row['currency_code'] ?? 'SAR');
                $symbol = (string) ($row['currency_symbol'] ?? 'ر.س');
            }
        } catch (Throwable $e) {
        }
    }

    return $cache[$cacheKey] = ['code' => $code, 'symbol' => $symbol];
}

function currency_symbol($context = null, ?int $tenantId = null) {
    return get_currency_settings($context, $tenantId)['symbol'];
}

function currency_code($context = null, ?int $tenantId = null) {
    return get_currency_settings($context, $tenantId)['code'];
}

function format_amount($amount, $context = null, ?int $tenantId = null) {
    return format_currency($amount, currency_symbol($context, $tenantId));
}

function format_amount_for_tenant($amount, int $tenantId, $context = null) {
    return format_currency($amount, currency_symbol($context, $tenantId));
}
function arabic_to_english($string) {
    $arabic_numerals = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    $english_numerals = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    return str_replace($arabic_numerals, $english_numerals, $string);
}
function english_to_arabic($string) {
    $english_numerals = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    $arabic_numerals = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
    return str_replace($english_numerals, $arabic_numerals, $string);
}
function get_status_name($status) {
    $statuses = [
        'paid' => 'مدفوع',
        'partial' => 'مدفوع جزئيًا',
        'unpaid' => 'غير مدفوع',
        'active' => 'نشط',
        'inactive' => 'غير نشط',
        'regular' => 'عادي',
        'vip' => 'VIP',
        'service' => 'خدمة',
        'product' => 'منتج',
        'cash' => 'كاش',
        'network' => 'شبكة',
        'credit' => 'آجل',
        'fixed' => 'ثابت',
        'commission' => 'عمولة',
        'mixed' => 'مختلط',
        'in' => 'وارد',
        'out' => 'صادر'
    ];

    return $statuses[$status] ?? $status;
}
function get_role_name($role) {
    $roles = [
        'super_admin' => 'مدير المنصة',
        'admin' => 'مدير',
        'accountant' => 'محاسب',
        'employee' => 'موظف'
    ];

    return $roles[$role] ?? $role;
}
function generate_invoice_number($pdo) {
    $year = date('Y');
    $month = date('m');
    $tenantId = function_exists('current_tenant_id') ? current_tenant_id() : 1;

    try {
        $prefix = "INV-{$year}{$month}-";
        if (function_exists('tenant_column_exists') && tenant_column_exists($pdo, 'invoices', 'tenant_id')) {
            $stmt = $pdo->prepare("
                SELECT invoice_number FROM invoices
                WHERE invoice_number LIKE ? AND tenant_id = ?
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute(["{$prefix}%", $tenantId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT invoice_number FROM invoices
                WHERE invoice_number LIKE ?
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute(["{$prefix}%"]);
        }
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['invoice_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "INV-{$year}{$month}-0001";
    }
}
function generate_purchase_number($pdo) {
    $year = date('Y');
    $month = date('m');
    $tenantId = function_exists('current_tenant_id') ? current_tenant_id() : 1;

    try {
        $prefix = "PUR-{$year}{$month}-";
        if (function_exists('tenant_column_exists') && tenant_column_exists($pdo, 'purchases', 'tenant_id')) {
            $stmt = $pdo->prepare("
                SELECT purchase_number FROM purchases
                WHERE purchase_number LIKE ? AND tenant_id = ?
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute(["{$prefix}%", $tenantId]);
        } else {
            $stmt = $pdo->prepare("
                SELECT purchase_number FROM purchases
                WHERE purchase_number LIKE ?
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute(["{$prefix}%"]);
        }
        $last = $stmt->fetch();

        if ($last) {
            $lastNum = intval(substr((string) $last['purchase_number'], -4));
            $new_num = str_pad($lastNum + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "PUR-{$year}{$month}-0001";
    }
}
function generate_inventory_issue_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT issue_number FROM inventory_issues
            WHERE issue_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "ISS-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['issue_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "ISS-{$year}{$month}-0001";
    }
}
function generate_supplier_payment_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT payment_number FROM supplier_payments
            WHERE payment_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "SPY-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['payment_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "SPY-{$year}{$month}-0001";
    }
}
function generate_payment_voucher_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT voucher_number FROM payment_vouchers
            WHERE voucher_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "PV-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['voucher_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "PV-{$year}{$month}-0001";
    }
}

function generate_general_receipt_voucher_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT receipt_number FROM general_receipt_vouchers
            WHERE receipt_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "GRV-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['receipt_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "GRV-{$year}{$month}-0001";
    }
}

function generate_general_payment_voucher_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT voucher_number FROM general_payment_vouchers
            WHERE voucher_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "GPV-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['voucher_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "GPV-{$year}{$month}-0001";
    }
}
function generate_employee_advance_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT advance_number FROM employee_advances
            WHERE advance_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "ADV-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['advance_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "ADV-{$year}{$month}-0001";
    }
}
function generate_payroll_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT payroll_number FROM employee_salary_payments
            WHERE payroll_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "PAY-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "PAY-{$year}{$month}-0001";
    }
}

function generate_employee_penalty_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT penalty_number FROM employee_penalties
            WHERE penalty_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "PEN-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['penalty_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "PEN-{$year}{$month}-0001";
    }
}

function generate_cash_transfer_number($pdo) {
    $year = date('Y');
    $month = date('m');

    try {
        $stmt = $pdo->prepare("
            SELECT transfer_number FROM cash_network_transfers
            WHERE transfer_number LIKE ?
            ORDER BY id DESC LIMIT 1
        ");
        $prefix = "TRF-{$year}{$month}-";
        $stmt->execute(["{$prefix}%"]);
        $last = $stmt->fetch();

        if ($last) {
            $last_num = intval(substr($last['transfer_number'], -4));
            $new_num = str_pad($last_num + 1, 4, '0', STR_PAD_LEFT);
        } else {
            $new_num = '0001';
        }

        return $prefix . $new_num;
    } catch (PDOException $e) {
        return "TRF-{$year}{$month}-0001";
    }
}
function calculate_age($birth_date) {
    $birth = new DateTime($birth_date);
    $today = new DateTime();
    $diff = $today->diff($birth);
    return $diff->y;
}
function validate_phone($phone) {
    $phone = preg_replace('/[\s\-]/', '', $phone);
    return preg_match('/^05[0-9]{8}$/', $phone);
}
function format_phone($phone) {
    if (strlen($phone) === 10) {
        return substr($phone, 0, 2) . ' ' . substr($phone, 2, 3) . ' ' . substr($phone, 5);
    }
    return $phone;
}
function date_diff_ar($start_date, $end_date = null) {
    if (!$end_date) {
        $end_date = date('Y-m-d');
    }

    $start = new DateTime($start_date);
    $end = new DateTime($end_date);
    $diff = $start->diff($end);

    if ($diff->y > 0) {
        return $diff->y . ' سنة';
    } elseif ($diff->m > 0) {
        return $diff->m . ' شهر';
    } elseif ($diff->d > 0) {
        return $diff->d . ' يوم';
    } else {
        return 'اليوم';
    }
}
function paginate($total_records, $records_per_page, $current_page, $base_url) {
    $total_pages = ceil($total_records / $records_per_page);

    if ($total_pages <= 1) {
        return '';
    }

    $html = '<nav><ul class="pagination justify-content-center">';
    $separator = strpos($base_url, '?') !== false ? '&' : '?';

    if ($current_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . $separator . 'page=' . ($current_page - 1) . '">السابق</a></li>';
    }

    for ($i = 1; $i <= $total_pages; $i++) {
        $active = $i == $current_page ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $base_url . $separator . 'page=' . $i . '">' . $i . '</a></li>';
    }

    if ($current_page < $total_pages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . $separator . 'page=' . ($current_page + 1) . '">التالي</a></li>';
    }

    $html .= '</ul></nav>';

    return $html;
}

function app_cache_dir() {
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'cache';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }

    return $dir;
}

function app_cache_path($key) {
    return app_cache_dir() . DIRECTORY_SEPARATOR . sha1($key) . '.cache.php';
}

function cache_get($key) {
    $path = app_cache_path($key);
    if (!is_file($path)) {
        return null;
    }

    $raw = (string) @file_get_contents($path);
    $payload = json_decode($raw, true);
    if (!is_array($payload) || !isset($payload['expires_at'])) {
        @unlink($path);
        return null;
    }

    if ((int) $payload['expires_at'] < time()) {
        @unlink($path);
        return null;
    }

    return $payload['value'] ?? null;
}

function cache_set($key, $value, $ttl_seconds = 60) {
    $payload = [
        'expires_at' => time() + max(1, (int) $ttl_seconds),
        'value' => $value,
    ];

    file_put_contents(app_cache_path($key), json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $value;
}

function cache_remember($key, $ttl_seconds, callable $resolver) {
    $cached = cache_get($key);
    if ($cached !== null) {
        return $cached;
    }

    return cache_set($key, $resolver(), $ttl_seconds);
}

function maybe_enable_response_compression() {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    if ((bool) ini_get('zlib.output_compression')) {
        return;
    }

    $acceptEncoding = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
    if (stripos($acceptEncoding, 'gzip') === false) {
        return;
    }

    if (function_exists('ob_gzhandler')) {
        ob_start('ob_gzhandler');
    }
}
function search_highlight($text, $search) {
    if (empty($search)) {
        return $text;
    }

    return preg_replace(
        '/(' . preg_quote($search, '/') . ')/i',
        '<mark>$1</mark>',
        $text
    );
}
function export_csv($filename, $data, $headers = []) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');

    $output = fopen('php://output', 'w');
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

    if (!empty($headers)) {
        fputcsv($output, $headers);
    }

    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}
function upload_file($file, $target_dir, $allowed_types = []) {
    $target_dir = rtrim($target_dir, '/');

    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $file_name = basename($file['name']);
    $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $new_file_name = uniqid() . '.' . $file_type;
    $target_file = $target_dir . '/' . $new_file_name;

    if (!empty($allowed_types) && !in_array($file_type, $allowed_types)) {
        return ['success' => false, 'message' => 'نوع الملف غير مسموح'];
    }

    if ($file['size'] > 5000000) {
        return ['success' => false, 'message' => 'حجم الملف أكبر من المسموح'];
    }

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return ['success' => true, 'file_name' => $new_file_name, 'file_path' => $target_file];
    }

    return ['success' => false, 'message' => 'فشل رفع الملف'];
}
function delete_file($file_path) {
    if (file_exists($file_path)) {
        return unlink($file_path);
    }
    return false;
}
function compress_image($source, $destination, $quality = 80, $max_width = 800) {
    $image_info = getimagesize($source);
    $image_type = $image_info[2];

    switch ($image_type) {
        case IMAGETYPE_JPEG:
            $image = imagecreatefromjpeg($source);
            break;
        case IMAGETYPE_PNG:
            $image = imagecreatefrompng($source);
            break;
        case IMAGETYPE_GIF:
            $image = imagecreatefromgif($source);
            break;
        default:
            return false;
    }

    $width = imagesx($image);
    $height = imagesy($image);

    if ($width > $max_width) {
        $new_height = ($height / $width) * $max_width;
        $new_image = imagecreatetruecolor($max_width, $new_height);
        imagecopyresampled($new_image, $image, 0, 0, 0, 0, $max_width, $new_height, $width, $height);
        $image = $new_image;
    }

    $result = imagejpeg($image, $destination, $quality);
    imagedestroy($image);

    return $result;
}
function get_client_ip() {
    $ip = '';
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        $ip = $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
    } else {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    }
    return $ip;
}
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}
function generate_random_code($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $code = '';
    for ($i = 0; $i < $length; $i++) {
        $code .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $code;
}
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}
?>



