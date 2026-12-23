<?php
/**
 * Halaman Login Administrator
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

if (isAdminLoggedIn()) {
    header('Location: ' . getBaseUrl() . '/admin/dashboard.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir tidak valid. Silakan muat ulang halaman.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $pdo = getDB();
            $stmt = $pdo->prepare('SELECT id, username, password, nama_lengkap, role FROM users WHERE username = ? LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$user['id'];
                $_SESSION['admin_username'] = $user['username'];
                $_SESSION['admin_nama'] = $user['nama_lengkap'];
                $_SESSION['admin_role'] = $user['role'];

                setFlash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
                header('Location: ' . getBaseUrl() . '/admin/dashboard.php');
                exit;
            } else {
                $error = 'Username atau password salah.';
            }
        }
    }
}

$pageTitle = 'Login Admin | TAMAGPU';
require_once __DIR__ . '/../includes/header.php';
$flash = getFlash();
?>

<div class="min-vh-100 d-flex align-items-center justify-content-center p-3">
    <div class="tech-card p-4 p-md-5 w-100" style="max-width: 440px;">
        <div class="text-center mb-4">
            <div class="brand-icon mx-auto mb-3" style="width: 54px; height: 54px; font-size: 1.6rem;">
                <i class="bi bi-shield-lock-fill"></i>
            </div>
            <h1 class="h4 fw-bold mb-1">Login Administrator</h1>
            <p class="small text-muted mb-0">Masuk untuk mengelola data GPU, kriteria, dan proses SAW.</p>
        </div>

        <?php if (!empty($flash)): ?>
            <div class="alert alert-<?= e($flash['type']) ?> small py-2">
                <?= e($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger small py-2">
                <i class="bi bi-exclamation-triangle-fill me-1"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

            <div class="mb-3">
                <label for="username" class="form-label small fw-semibold">Username</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Masukkan username" value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-key"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Masukkan password" required>
                </div>
            </div>

            <button type="submit" class="btn btn-glow w-100 py-2 mb-3">
                <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Panel Admin
            </button>
        </form>

        <div class="p-3 rounded-3 small mb-3" style="background: rgba(59,130,246,0.08); border: 1px solid rgba(59,130,246,0.25);">
            <div class="fw-semibold text-info mb-1"><i class="bi bi-info-circle me-1"></i>Akun Demo:</div>
            <div class="font-mono text-muted">Username: <strong class="text-light">admin</strong> &bull; Password: <strong class="text-light">password</strong></div>
        </div>

        <div class="text-center">
            <a href="<?= e($baseUrl) ?>/index.php" class="small text-muted text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i> Kembali ke Beranda Publik
            </a>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
