# File Audit Summary

Generated from `scripts/audit_project_files.php` on 2026-04-13.

This summary focuses on actionable project files only. Composer-managed `vendor/` files, uploads, and runtime data were scanned, but they are generally not treated as orphaned source files.

## 1) Empty Files

| Path | Size | Recommendation |
| --- | ---: | --- |
| `temp_tenants.html` | 0 bytes | Delete immediately |

## 2) Suspicious / Encoded Files

| Path | Size | Why it stands out | Recommendation |
| --- | ---: | --- | --- |
| `includes/backup_manager.php` | 40053 bytes | Not readable as normal PHP source and contains garbled/unexpected text | Archive first, then delete if no external dependency exists |

## 3) Temporary / Backup / Orphan Candidates

| Path | Last modified | Why it stands out | Recommendation |
| --- | --- | --- | --- |
| `temp_index.html` | 2026-04-07 18:58:15 | Temporary artifact from testing / migration | Archive or delete after verification |
| `temp_tenants.html` | 2026-04-07 18:58:15 | Temporary artifact, also empty | Delete |
| `tmp_actual_schema.sql` | 2026-04-06 00:38:47 | Temporary SQL snapshot | Archive or delete after verification |
| `tmp_cp1252.txt` | 2026-04-05 21:49:20 | Encoding test file | Archive or delete after verification |
| `tmp_cp1256.txt` | 2026-04-05 21:49:20 | Encoding test file | Archive or delete after verification |
| `tmp_fix.txt` | 2026-04-05 21:49:10 | Encoding/fix test file | Archive or delete after verification |
| `tmp_latin1.txt` | 2026-04-05 21:49:20 | Encoding test file | Archive or delete after verification |
| `_tmp_ar.txt` | 2026-04-05 22:17:39 | Temporary scratch file | Archive or delete after verification |
| `_tmp_business_logic_replacement.txt` | 2026-04-05 22:11:27 | Temporary replacement text file | Archive or delete after verification |
| `config/database_encoding_cleanup.sql` | 2026-04-11 22:46:01 | One-off cleanup script, no current references found | Archive first, then delete if still unused |
| `config/database_encoding_cleanup_safe.sql` | 2026-04-11 22:45:29 | One-off cleanup script, no current references found | Archive first, then delete if still unused |
| `database_report.php` | 2026-04-11 22:31:01 | No references found in project source | Archive first, then delete if still unused |
| `fix_encoding.php` | 2026-04-11 22:28:07 | No references found in project source | Archive first, then delete if still unused |
| `index_redirect_body.html` | 2026-04-07 19:15:58 | No references found in project source | Archive first, then delete if still unused |
| `scripts/.tmp_sessions/sess_3nmrt688but85mb31kagne8qgf` | 2026-04-11 22:42:45 | Temporary session artifact | Archive or delete after verification |
| `scripts/.tmp_sessions/sess_fklv95nfb60kknbdj476a4o339` | 2026-04-07 18:38:17 | Temporary session artifact | Archive or delete after verification |
| `scripts/test_postgres_import.ps1` | 2026-04-13 22:08:29 | Manual utility script, not referenced by the app | Keep if you still use it; otherwise archive |

## 4) Safe Cleanup Plan

1. Delete `temp_tenants.html` immediately.
2. Move all `temp*`, `tmp*`, and `_tmp*` files to an archive folder first.
3. Keep the archive for 14 days before permanent deletion.
4. Review `includes/backup_manager.php` manually, because it looks corrupted or encoded.
5. Do not bulk-delete `vendor/`, `storage/`, or `uploads/` without checking whether the files are runtime data or dependencies.
