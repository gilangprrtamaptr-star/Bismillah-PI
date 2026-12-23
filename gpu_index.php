<?php
/**
 * Daftar Data Alternatif GPU (Admin CRUD - Read, Search, Filter)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$pdo = getDB();

$search = trim((string)($_GET['q'] ?? ''));
$brand = trim((string)($_GET['merek'] ?? ''));

$sql = 'SELECT * FROM alternatif_gpu WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND nama_gpu LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($brand !== '') {
    $sql .= ' AND merek = ?';
    $params[] = $brand;
}
$sql .= ' ORDER BY id ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$gpus = $stmt->fetchAll();

$brands = $pdo->query('SELECT DISTINCT merek FROM alternatif_gpu ORDER BY merek ASC')->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = 'Data Alternatif GPU | Admin TAMAGPU';
$headerTitle = 'Data Alternatif GPU';
$headerSubtitle = 'Kelola daftar kartu grafis bekas (Tambah, Lihat, Edit, Hapus)';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="tech-card p-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <form method="GET" action="" class="d-flex flex-wrap gap-2 flex-grow-1">
            <div class="input-group input-group-sm" style="max-width: 260px;">
                <span class="input-group-text bg-dark border-secondary text-muted"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Cari nama GPU..." value="<?= e($search) ?>">
            </div>
            <select name="merek" class="form-select form-select-sm" style="max-width: 160px;">
                <option value="">Semua Merek</option>
                <?php foreach ($brands as $b): ?>
                    <option value="<?= e($b) ?>" <?= $brand === $b ? 'selected' : '' ?>><?= e($b) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
            <?php if ($search !== '' || $brand !== ''): ?>
                <a href="<?= e($baseUrl) ?>/admin/gpu_index.php" class="btn btn-sm btn-outline-secondary">Reset</a>
            <?php endif; ?>
        </form>

        <a href="<?= e($baseUrl) ?>/admin/gpu_form.php" class="btn btn-glow btn-sm px-3">
            <i class="bi bi-plus-lg me-1"></i> Tambah GPU Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table table-tech table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>GPU</th>
                    <th>Merek</th>
                    <th>Harga Bekas</th>
                    <th>Performa</th>
                    <th>VRAM</th>
                    <th>TDP</th>
                    <th>Kondisi Fisik</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($gpus)): ?>
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">Belum ada data GPU yang sesuai.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($gpus as $idx => $g): ?>
                        <tr>
                            <td class="font-mono small text-muted"><?= $idx + 1 ?></td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="<?= e(getGpuImageUrl($g['foto_gpu'], $baseUrl)) ?>" alt="<?= e($g['nama_gpu']) ?>" class="gpu-thumb">
                                    <div>
                                        <div class="fw-semibold"><?= e($g['nama_gpu']) ?></div>
                                        <?php if ((int)$g['is_demo'] === 1): ?>
                                            <span class="badge bg-info-subtle text-info border border-info-subtle" style="font-size: 0.65rem;">Data Simulasi / Demo</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><span class="badge bg-secondary-subtle text-light"><?= e($g['merek']) ?></span></td>
                            <td class="font-mono small"><?= e(formatRupiah((int)$g['harga_bekas'])) ?></td>
                            <td class="font-mono"><?= number_format((float)$g['skor_performa'], 0) ?></td>
                            <td class="font-mono"><?= rtrim(rtrim(number_format((float)$g['vram_gb'], 2, '.', ''), '0'), '.') ?> GB</td>
                            <td class="font-mono"><?= (int)$g['tdp_watt'] ?> W</td>
                            <td>
                                <span class="badge <?= e(getKondisiBadgeClass((int)$g['kondisi_fisik'])) ?>">
                                    <?= (int)$g['kondisi_fisik'] ?> (<?= e(getKondisiLabel((int)$g['kondisi_fisik'])) ?>)
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= e($baseUrl) ?>/detail_gpu.php?id=<?= (int)$g['id'] ?>" class="btn btn-outline-info" title="Lihat Detail" aria-label="Lihat detail <?= e($g['nama_gpu']) ?>">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                    </a>
                                    <a href="<?= e($baseUrl) ?>/admin/gpu_form.php?id=<?= (int)$g['id'] ?>" class="btn btn-outline-warning" title="Edit" aria-label="Edit <?= e($g['nama_gpu']) ?>">
                                        <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                    </a>
                                    <form method="POST" action="<?= e($baseUrl) ?>/admin/gpu_delete.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus GPU <?= e($g['nama_gpu']) ?>?');">
                                        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">
                                        <input type="hidden" name="id" value="<?= (int)$g['id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus" aria-label="Hapus <?= e($g['nama_gpu']) ?>" style="border-top-left-radius:0;border-bottom-left-radius:0;">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
