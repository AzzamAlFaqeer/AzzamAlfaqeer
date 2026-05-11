<?php

function backup_read_head(string $path, int $maxBytes = 16384): string
{
    if (!is_file($path) || $maxBytes <= 0) {
        return '';
    }

    $handle = @fopen($path, 'rb');
    if ($handle === false) {
        return '';
    }

    $data = fread($handle, $maxBytes);
    fclose($handle);

    return is_string($data) ? $data : '';
}

function backup_looks_like_mysql_dump(string $content): bool
{
    foreach ([
        'SET FOREIGN_KEY_CHECKS = 0',
        'SET NAMES utf8mb4',
        'AUTO_INCREMENT',
        'ENGINE=InnoDB',
        'UNSIGNED',
        'INSERT INTO `',
        'DROP TABLE IF EXISTS `',
    ] as $pattern) {
        if (stripos($content, $pattern) !== false) {
            return true;
        }
    }

    return false;
}

function backup_detect_legacy_mysql_dump(string $archivePath): array
{
    $result = [
        'legacy' => false,
        'format' => 'unknown',
        'entry' => null,
        'reason' => null,
    ];

    if (!is_file($archivePath)) {
        $result['reason'] = 'file_missing';
        return $result;
    }

    $lowerPath = strtolower($archivePath);
    if (str_ends_with($lowerPath, '.sql')) {
        if (backup_looks_like_mysql_dump(backup_read_head($archivePath))) {
            $result['legacy'] = true;
            $result['format'] = 'mysql_sql_dump';
            $result['entry'] = basename($archivePath);
            $result['reason'] = 'mysql_dump_signatures_found';
        }

        return $result;
    }

    if ((str_ends_with($lowerPath, '.tar.gz') || str_ends_with($lowerPath, '.tgz') || str_ends_with($lowerPath, '.tar')) && class_exists('PharData')) {
        try {
            $archive = new PharData($archivePath);
            foreach (['database.sql', 'schema.sql', 'dump.sql'] as $entryName) {
                if (!isset($archive[$entryName])) {
                    continue;
                }

                $head = backup_read_head('phar://' . $archivePath . '/' . $entryName);
                if (backup_looks_like_mysql_dump($head)) {
                    $result['legacy'] = true;
                    $result['format'] = 'mysql_tar_dump';
                    $result['entry'] = $entryName;
                    $result['reason'] = 'mysql_dump_signatures_found';
                    return $result;
                }
            }

            if (isset($archive['database.sql'])) {
                $result['format'] = 'tar_dump';
                $result['entry'] = 'database.sql';
            }
        } catch (Throwable $e) {
            $result['reason'] = 'tar_inspection_failed';
        }
    }

    return $result;
}

function backup_legacy_mysql_message(string $archivePath): string
{
    return 'هذه النسخة الاحتياطية ' . basename($archivePath) . ' هي dump قديم بصيغة MySQL ولا يمكن استعادتها مباشرة داخل PostgreSQL.';
}
