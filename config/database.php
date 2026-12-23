<?php
/**
 * Konfigurasi Koneksi Database (PDO MySQL)
 * Database: spk_gpu_saw
 */

declare(strict_types=1);

define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'spk_gpu_saw');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default XAMPP/Laragon kosong

/**
 * Mengembalikan instance PDO singleton.
 */
function getDB(): PDO
{
    static $pdo = null;

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            DB_HOST,
            DB_PORT,
            DB_NAME
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            die(
                '<div style="font-family:sans-serif;max-width:600px;margin:40px auto;padding:24px;background:#111827;color:#f3f4f6;border-radius:12px;border:1px solid #ef4444;">' .
                '<h2 style="color:#f87171;margin-top:0;">Koneksi Database Gagal</h2>' .
                '<p>Pastikan MySQL berjalan di XAMPP/Laragon dan database <code>spk_gpu_saw</code> sudah di-import.</p>' .
                '<p style="font-size:0.875rem;color:#9ca3af;">Detail: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>' .
                '</div>'
            );
        }
    }

    return $pdo;
}

/**
 * Menentukan base URL relatif secara dinamis agar berjalan baik di root maupun subfolder (misal /spk-gpu-saw/).
 */
function getBaseUrl(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $dir = dirname($scriptName);

    // Jika berada di dalam folder /admin, naik satu level ke root proyek
    if (preg_match('#/admin$#', $dir)) {
        $dir = dirname($dir);
    }

    $dir = rtrim($dir, '/');
    return $dir === '' ? '' : $dir;
}
