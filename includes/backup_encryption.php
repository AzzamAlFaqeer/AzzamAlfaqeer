<?php

function backup_encrypt_available(): bool
{
    return function_exists('openssl_encrypt') && function_exists('openssl_decrypt');
}

function backup_get_encryption_key(): string
{
    $keyFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'backup.key';

    if (!is_file($keyFile)) {
        $randomKey = bin2hex(openssl_random_pseudo_bytes(32));
        file_put_contents($keyFile, $randomKey);
        chmod($keyFile, 0400);
    }

    return file_get_contents($keyFile);
}

function backup_encrypt_data(string $data): string
{
    if (!backup_encrypt_available()) {
        return $data;
    }

    $key = backup_get_encryption_key();
    $iv = openssl_random_pseudo_bytes(16);

    $encrypted = openssl_encrypt($data, 'AES-256-CBC', hex2bin($key), OPENSSL_RAW_DATA, $iv);

    if ($encrypted === false) {
        throw new RuntimeException('فشل تشفير البيانات.');
    }

    return base64_encode($iv . $encrypted);
}

function backup_decrypt_data(string $data): string
{
    if (!backup_encrypt_available()) {
        return $data;
    }

    $key = backup_get_encryption_key();
    $decoded = base64_decode($data);

    if ($decoded === false || strlen($decoded) < 16) {
        throw new RuntimeException('بيانات مشفرة غير صالحة.');
    }

    $iv = substr($decoded, 0, 16);
    $encrypted = substr($decoded, 16);

    $decrypted = openssl_decrypt($encrypted, 'AES-256-CBC', hex2bin($key), OPENSSL_RAW_DATA, $iv);

    if ($decrypted === false) {
        throw new RuntimeException('فشل فك تشفير البيانات.');
    }

    return $decrypted;
}

function backup_encrypt_file(string $sourcePath, string $targetPath): void
{
    if (!backup_encrypt_available()) {
        copy($sourcePath, $targetPath);
        return;
    }

    $data = file_get_contents($sourcePath);
    if ($data === false) {
        throw new RuntimeException('تعذر قراءة الملف المراد تشفيره.');
    }

    $encrypted = backup_encrypt_data($data);

    if (file_put_contents($targetPath, $encrypted) === false) {
        throw new RuntimeException('تعذر كتابة الملف المشفر.');
    }
}

function backup_decrypt_file(string $sourcePath, string $targetPath): void
{
    if (!backup_encrypt_available()) {
        copy($sourcePath, $targetPath);
        return;
    }

    $data = file_get_contents($sourcePath);
    if ($data === false) {
        throw new RuntimeException('تعذر قراءة الملف المشفر.');
    }

    $decrypted = backup_decrypt_data($data);

    if (file_put_contents($targetPath, $decrypted) === false) {
        throw new RuntimeException('تعذر كتابة الملف المفكوك.');
    }
}

function backup_is_encrypted_archive(string $archivePath): bool
{
    if (!is_file($archivePath)) {
        return false;
    }

    $size = filesize($archivePath);
    if ($size === false || $size < 32) {
        return false;
    }

    $handle = fopen($archivePath, 'rb');
    if ($handle === false) {
        return false;
    }

    $header = fread($handle, 32);
    fclose($handle);

    if ($header === false) {
        return false;
    }

    $decoded = @base64_decode(substr($header, 0, 24));
    return ($decoded !== false && strlen($decoded) >= 16);
}