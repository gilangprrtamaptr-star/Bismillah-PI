<?php
/**
 * Helper Autentikasi, Session, Keamanan (XSS & CSRF), dan Flash Message
 */

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/database.php';

/**
 * Escaping output untuk mencegah XSS.
 */
function e(string|int|float|null $value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Format Rupiah.
 */
function formatRupiah(int|float|string $angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

/**
 * Label kondisi fisik GPU (1-4).
 */
function getKondisiLabel(int $skor): string
{
    return match ($skor) {
        1 => 'Kurang',
        2 => 'Cukup',
        3 => 'Baik',
        4 => 'Sangat Baik / Mulus',
        default => 'Tidak Diketahui',
    };
}

/**
 * Badge class untuk kondisi fisik.
 */
function getKondisiBadgeClass(int $skor): string
{
    return match ($skor) {
        1 => 'bg-danger-subtle text-danger border border-danger-subtle',
        2 => 'bg-warning-subtle text-warning border border-warning-subtle',
        3 => 'bg-info-subtle text-info border border-info-subtle',
        4 => 'bg-success-subtle text-success border border-success-subtle',
        default => 'bg-secondary-subtle text-secondary',
    };
}

/**
 * Ambil URL gambar GPU (lokal upload atau fallback SVG lokal).
 */
function getGpuImageUrl(?string $filename, string $baseUrl = ''): string
{
    if (!empty($filename)) {
        $safeFile = basename($filename);
        $fullPath = __DIR__ . '/../assets/img/uploads/' . $safeFile;
        if (is_file($fullPath)) {
            return $baseUrl . '/assets/img/uploads/' . rawurlencode($safeFile);
        }
    }
    return $baseUrl . '/assets/img/gpu-placeholder.svg';
}

/**
 * Cek apakah admin sedang login.
 */
function isAdminLoggedIn(): bool
{
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Proteksi halaman khusus admin.
 */
function requireAdmin(): void
{
    if (!isAdminLoggedIn()) {
        setFlash('warning', 'Silakan login terlebih dahulu untuk mengakses halaman Administrator.');
        header('Location: ' . getBaseUrl() . '/admin/login.php');
        exit;
    }
}

/**
 * Set flash message satu kali tampil.
 */
function setFlash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type, // success, danger, warning, info
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus flash message.
 */
function getFlash(): ?array
{
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Generate atau ambil CSRF token.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi CSRF token dari POST request.
 */
function verifyCsrfToken(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}
