<?php
/**
 * Helper untuk membaca file .env tanpa library eksternal
 * Aman dan sesuai standar Twelve-Factor App
 */
function loadEnv($filePath) {
    if (!file_exists($filePath)) {
        return false;
    }

    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Abaikan komentar
        $line = trim($line);
        if (empty($line) || strpos($line, '#') === 0) {
            continue;
        }

        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);

            // Hilangkan tanda kutip jika ada
            $value = trim($value, '"\'');

            // Simpan ke $_ENV dan putenv
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
    return true;
}

// Panggil otomatis
loadEnv(dirname(__DIR__) . '/.env');

function env($key, $default = null) {
    if (isset($_ENV[$key])) {
        return $_ENV[$key];
    }
    $val = getenv($key);
    return ($val !== false) ? $val : $default;
}
