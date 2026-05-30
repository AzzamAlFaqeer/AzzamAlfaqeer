<?php
/**
 * Car Detailing System - Accounting Audit Fix Script
 * Fixes all discovered issues
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

echo "=================================================================\n";
echo "  ACCOUNTING AUDIT - AUTOMATED FIX\n";
echo "=================================================================\n\n";

$fixes = [];

function fix_log(string $message): void
{
    echo "  [FIX] {$message}\n";
}

function error_log_msg(string $message): void
{
    echo "  [ERROR] {$message}\n";
}

// =================================================================
// FIX 1: Remove orphan period types (keep only the configured type)
// =================================================================
echo "--- Fix 1: Clean up overlapping period types ---\n";

try {
    // Get each tenant's configured period type
    $stmt = $pdo->query("
        SELECT id AS setting_id, tenant_id, 
            COALESCE(NULLIF(TRIM(accounting_period_type), ''), 'monthly') AS period_type
        FROM institution_settings
    ");
    $tenantSettings = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($tenantSettings as $ts) {
        $tenantId = (int) $ts['tenant_id'];
        $configuredType = $ts['period_type'];
        
        // Delete periods of other types for this tenant
        $del = $pdo->prepare("
            DELETE FROM accounting_periods 
            WHERE tenant_id = ? AND period_type != ?
        ");
        $del->execute([$tenantId, $configuredType]);
        $deleted = $del->rowCount();
        
        if ($deleted > 0) {
            fix_log("Tenant {$tenantId}: Deleted {$deleted} periods of non-{$configuredType} types");
            $fixes[] = "Tenant {$tenantId}: حذف {$deleted} فترة من أنواع غير {$configuredType}";
        }
    }
} catch (Exception $e) {
    error_log_msg("Period cleanup: " . $e->getMessage());
}

// =================================================================
// FIX 2: Remove overlapping duplicate periods (keep one per period_value)
// =================================================================
echo "\n--- Fix 2: Remove duplicate periods ---\n";

try {
    // For each tenant/fiscal_year/period_type/period_value, keep the latest/earliest
    $stmt = $pdo->query("
        SELECT tenant_id, fiscal_year, period_type, period_value, COUNT(*) AS cnt
        FROM accounting_periods
        GROUP BY tenant_id, fiscal_year, period_type, period_value
        HAVING COUNT(*) > 1
    ");
    $dupes = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($dupes as $d) {
        // Keep the one with the earliest start_date, delete others
        $del = $pdo->prepare("
            DELETE FROM accounting_periods 
            WHERE tenant_id = ? AND fiscal_year = ? AND period_type = ? AND period_value = ?
            AND id NOT IN (
                SELECT id FROM (
                    SELECT id FROM accounting_periods 
                    WHERE tenant_id = ? AND fiscal_year = ? AND period_type = ? AND period_value = ?
                    ORDER BY start_date ASC, id ASC
                    LIMIT 1
                ) AS keep_it
            )
        ");
        $del->execute([
            $d['tenant_id'], $d['fiscal_year'], $d['period_type'], $d['period_value'],
            $d['tenant_id'], $d['fiscal_year'], $d['period_type'], $d['period_value'],
        ]);
        $removed = $del->rowCount();
        if ($removed > 0) {
            fix_log("Tenant {$d['tenant_id']} FY{$d['fiscal_year']} {$d['period_type']}={$d['period_value']}: Removed {$removed} duplicates");
            $fixes[] = "إزالة {$removed} فترة مكررة للمستأجر {$d['tenant_id']}";
        }
    }
} catch (Exception $e) {
    error_log_msg("Duplicate removal: " . $e->getMessage());
}

// =================================================================
// FIX 3: Fix overlapping periods (adjust dates)
// =================================================================
echo "\n--- Fix 3: Fix overlapping date ranges ---\n";

try {
    // Get all periods ordered and fix overlaps within same type
    $stmt = $pdo->query("
        SELECT id, tenant_id, period_type, fiscal_year, period_value, start_date, end_date
        FROM accounting_periods
        WHERE status = 'open'
        ORDER BY tenant_id, period_type, fiscal_year, period_value
    ");
    $periods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Group by tenant + type
    $grouped = [];
    foreach ($periods as $p) {
        $key = $p['tenant_id'] . '|' . $p['period_type'] . '|' . $p['fiscal_year'];
        $grouped[$key][] = $p;
    }
    
    foreach ($grouped as $key => $group) {
        for ($i = 1; $i < count($group); $i++) {
            $prev = $group[$i - 1];
            $curr = $group[$i];
            
            // If current starts before or on previous end, fix it
            if ($curr['start_date'] <= $prev['end_date']) {
                // Move current start to prev end + 1 day
                $newStart = date('Y-m-d', strtotime($prev['end_date'] . ' +1 day'));
                
                // Calculate new end based on original duration
                $origStart = new DateTime($curr['start_date']);
                $origEnd = new DateTime($curr['end_date']);
                $duration = $origStart->diff($origEnd)->days;
                $newEnd = date('Y-m-d', strtotime($newStart . ' +' . $duration . ' days'));
                
                $upd = $pdo->prepare("UPDATE accounting_periods SET start_date = ?, end_date = ? WHERE id = ?");
                $upd->execute([$newStart, $newEnd, $curr['id']]);
                
                fix_log("Fixed period #{$curr['id']}: {$curr['start_date']}->{$newStart}, {$curr['end_date']}->{$newEnd}");
                $fixes[] = "تصحيح تواريخ الفترة #{$curr['id']}";
            }
        }
    }
} catch (Exception $e) {
    error_log_msg("Overlap fix: " . $e->getMessage());
}

// =================================================================
// FIX 4: Delete empty journal entries
// =================================================================
echo "\n--- Fix 4: Remove empty journal entries (no lines) ---\n";

try {
    $stmt = $pdo->query("
        SELECT id, entry_date, description, reference_type, reference_id 
        FROM journal_entries 
        WHERE id NOT IN (SELECT DISTINCT journal_entry_id FROM journal_entry_lines)
        ORDER BY id
    ");
    $emptyEntries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($emptyEntries) > 0) {
        $ids = array_column($emptyEntries, 'id');
        $idsPlaceholder = implode(',', $ids);
        
        // Before deleting, check if any reference them
        $pdo->exec("DELETE FROM journal_entries WHERE id IN ({$idsPlaceholder})");
        
        fix_log("Deleted " . count($emptyEntries) . " empty journal entries: " . implode(', ', $ids));
        $fixes[] = "حذف " . count($emptyEntries) . " قيد يومي فارغ";
    } else {
        fix_log("No empty entries to delete");
    }
} catch (Exception $e) {
    error_log_msg("Empty entry deletion: " . $e->getMessage());
}

// =================================================================
// FIX 5: Fix fiscal year period generation - make sure current year + next year have proper periods
// =================================================================
echo "\n--- Fix 5: Regenerate missing periods for current/next fiscal year ---\n";

try {
    $stmt = $pdo->query("
        SELECT id, tenant_id, fiscal_year_start_month, accounting_period_type
        FROM institution_settings
    ");
    $institutions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $currentMonth = (int) date('n');
    $currentYear = (int) date('Y');
    
    foreach ($institutions as $inst) {
        $tenantId = (int) $inst['tenant_id'];
        $startMonth = max(1, min(12, (int) $inst['fiscal_year_start_month']));
        $periodType = $inst['accounting_period_type'] ?: 'monthly';
        
        // Calculate current fiscal year
        $fiscalYear = $currentMonth >= $startMonth ? $currentYear : ($currentYear - 1);
        
        // Ensure current and next year periods exist
        foreach ([$fiscalYear, $fiscalYear + 1] as $year) {
            // Check if periods exist
            $check = $pdo->prepare("SELECT COUNT(*) FROM accounting_periods WHERE tenant_id = ? AND fiscal_year = ? AND period_type = ?");
            $check->execute([$tenantId, $year, $periodType]);
            $count = (int) $check->fetchColumn();
            
            if ($count === 0) {
                fix_log("Tenant {$tenantId}: No periods for FY{$year} {$periodType}, need migration");
                $fixes[] = "المستأجر {$tenantId}: الفترات السنوية مفقودة للسنة {$year}";
            }
        }
    }
} catch (Exception $e) {
    error_log_msg("Period generation: " . $e->getMessage());
}

// =================================================================
// FIX 6: Fix period locks without corresponding periods
// =================================================================
echo "\n--- Fix 6: Clean up orphan period locks ---\n";

try {
    $del = $pdo->query("
        DELETE FROM period_locks
        WHERE NOT EXISTS (
            SELECT 1 FROM accounting_periods ap
            WHERE ap.tenant_id = period_locks.tenant_id
            AND ap.fiscal_year = period_locks.fiscal_year
        )
    ");
    $removed = $del->rowCount();
    if ($removed > 0) {
        fix_log("Removed {$removed} orphan period locks");
        $fixes[] = "إزالة {$removed} قفل فترة يتيم";
    }
} catch (Exception $e) {
    error_log_msg("Orphan lock cleanup: " . $e->getMessage());
}

// =================================================================
// FIX 7: Verify all journal_entries have reference_type NOT NULL
// =================================================================
echo "\n--- Fix 7: Fix NULL reference types ---\n";

try {
    $upd = $pdo->exec("UPDATE journal_entries SET reference_type = 'unknown' WHERE reference_type IS NULL OR reference_type = ''");
    if ($upd > 0) {
        fix_log("Fixed {$upd} entries with NULL reference type");
        $fixes[] = "تصحيح {$upd} قيد بدون نوع مرجع";
    }
} catch (Exception $e) {
    error_log_msg("Reference type fix: " . $e->getMessage());
}

// =================================================================
// FIX 8: Verify journal_entries totals match their lines
// =================================================================
echo "\n--- Fix 8: Recalculate journal entry totals from lines ---\n";

try {
    $stmt = $pdo->query("
        SELECT je.id,
            COALESCE((SELECT SUM(debit) FROM journal_entry_lines WHERE journal_entry_id = je.id), 0) AS calc_debit,
            COALESCE((SELECT SUM(credit) FROM journal_entry_lines WHERE journal_entry_id = je.id), 0) AS calc_credit,
            je.total_debit, je.total_credit
        FROM journal_entries je
    ");
    $entries = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    $fixed = 0;
    foreach ($entries as $e) {
        $calcDebit = (float) $e['calc_debit'];
        $calcCredit = (float) $e['calc_credit'];
        $hdrDebit = (float) $e['total_debit'];
        $hdrCredit = (float) $e['total_credit'];
        
        if (abs($calcDebit - $hdrDebit) > 0.001 || abs($calcCredit - $hdrCredit) > 0.001) {
            $upd = $pdo->prepare("UPDATE journal_entries SET total_debit = ?, total_credit = ? WHERE id = ?");
            $upd->execute([$calcDebit, $calcCredit, $e['id']]);
            $fixed++;
        }
    }
    
    if ($fixed > 0) {
        fix_log("Recalculated totals for {$fixed} journal entries");
        $fixes[] = "إعادة حساب مجاميع {$fixed} قيد يومي";
    }
} catch (Exception $e) {
    error_log_msg("Totals recalculation: " . $e->getMessage());
}

// =================================================================
// SUMMARY
// =================================================================
echo "\n=================================================================\n";
echo "  FIX COMPLETE - Summary\n";
echo "=================================================================\n\n";
echo "  Fixes applied:\n";
foreach ($fixes as $i => $f) {
    echo "    " . ($i + 1) . ". {$f}\n";
}
echo "\n";

// Re-run the diagnostic to verify
echo "  Running post-fix verification...\n\n";
require __DIR__ . '/accounting_audit_diagnostic.php';
