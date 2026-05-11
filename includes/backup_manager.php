<?php
/**
 * Legacy backup manager compatibility bridge.
 *
 * The project now uses `includes/backup_service.php` as the canonical backup
 * implementation. This file is intentionally kept as a clean shim so older
 * includes do not break if they still reference `backup_manager.php`.
 */

require_once __DIR__ . '/backup_service.php';

