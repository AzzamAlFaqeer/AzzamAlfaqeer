# Legacy MySQL Backup Report

Generated from `scripts/backup_legacy_audit.php` on 2026-04-13.

Legacy files have been moved into `storage/backups/legacy_mysql/` to keep them out of the active restore path.

## Summary
- Legacy backups found: 8
- Safe PostgreSQL restore: not supported for these files as-is
- Recommended action: keep as archive until converted, or convert to PostgreSQL dump format in a controlled migration step
- Converted PostgreSQL candidate created: `storage/backups/legacy_mysql/pre_live_multitenant_20260407_024249.postgres.sql`
- Static validation passed for the converted PostgreSQL candidate
- Import check helper created: `scripts/test_postgres_import.ps1`

## Findings

| File | Format | Entry | Recommendation |
| --- | --- | --- | --- |
| `storage/backups/legacy_mysql/backup-20260405-230124-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/backup-20260405-230921-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/backup-20260405-231230-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/backup-20260405-232402-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/backup-20260405-232414-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/backup-20260405-233457-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Archive only, convert if the data is still needed |
| `storage/backups/legacy_mysql/pre_live_multitenant_20260407_024249.sql` | `mysql_sql_dump` | `pre_live_multitenant_20260407_024249.sql` | Highest priority candidate for conversion or archival tagging |
| `storage/backups/legacy_mysql/backup-20260407-231044-manual.tar.gz` | `mysql_tar_dump` | `database.sql` | Tenant-specific archive; convert only if tenant 5 data is still required |
| `storage/backups/legacy_mysql/pre_live_multitenant_20260407_024249.postgres.sql` | `postgres_sql_dump` | `pre_live_multitenant_20260407_024249.sql` | Converted PostgreSQL candidate; validate before any restore |

## Recommended next steps
1. Keep all 8 original files as legacy archives until the conversion path is confirmed.
2. Validate the generated PostgreSQL dump before using it for any restore.
3. If the data is only for historical reference, keep it in the dedicated `legacy_mysql` archive folder and exclude it from restore flows.
4. Once a file is converted successfully, keep the original archive untouched for rollback.
5. Run a live PostgreSQL import test on the converted candidate when `psql` is available.
6. Use `scripts/test_postgres_import.ps1` to execute the live import check.
