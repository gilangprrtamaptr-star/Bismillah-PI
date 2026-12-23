<?php
/**
 * Handler Hapus Data Alternatif GPU (POST + CSRF)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
    exit;
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
    setFlash('danger', 'Token keamanan tidak valid.');
    header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
    exit;
}

$gpuId = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if (!$gpuId) {
    setFlash('danger', 'ID GPU tidak valid.');
    header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
    exit;
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT nama_gpu, foto_gpu FROM alternatif_gpu WHERE id = ? LIMIT 1');
$stmt->execute([$gpuId]);
$gpu = $stmt->fetch();

if (!$gpu) {
    setFlash('danger', 'Data GPU tidak ditemukan.');
    header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
    exit;
}

$delStmt = $pdo->prepare('DELETE FROM alternatif_gpu WHERE id = ?');
$delStmt->execute([$gpuId]);

// Hapus file foto lokal jika ada
if (!empty($gpu['foto_gpu'])) {
    $filePath = __DIR__ . '/../assets/img/uploads/' . basename($gpu['foto_gpu']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

setFlash('success', 'Data GPU "' . $gpu['nama_gpu'] . '" berhasil dihapus.');
header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
exit;
