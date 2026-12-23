<?php
/**
 * Dashboard Administrator
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/saw_engine.php';

$pdo = getDB();
$saw = calculateSAW($pdo);

$totalGpu = count($saw['alternatif']);
$totalKriteria = count($saw['kriteria']);
$topGpu = $saw['top_gpu'];

// Daftar GPU terbaru (berdasarkan id DESC)
$recentGpus = $pdo->query('SELECT * FROM alternatif_gpu ORDER BY id DESC LIMIT 5')->fetchAll();

$chartLabels = array_map(static fn(array $r): string => $r['gpu']['nama_gpu'], $saw['results']);
$chartScores = array_map(static fn(array $r): float => round((float)$r['skor_saw'], 4), $saw['results']);

$pageTitle = 'Dashboard Admin | TAMAGPU';
$headerTitle = 'Dashboard Sistem';
$headerSubtitle = 'Ringkasan data GPU, kriteria penilaian, dan peringkat SAW terkini';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="stat-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted mb-1">Total GPU Tersedia</div>
                    <div class="h2 fw-bold font-mono mb-0"><?= $totalGpu ?></div>
                    <div class="small text-info mt-1">Alternatif aktif di database</div>
                </div>
                <div class="stat-icon bg-primary-subtle text-primary">
                    <i class="bi bi-gpu-card"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card h-100">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <div class="small text-muted mb-1">Total Kriteria Penilaian</div>
                    <div class="h2 fw-bold font-mono mb-0"><?= $totalKriteria ?></div>
                    <div class="small text-success mt-1">Total bobot: <?= number_format($saw['total_weight'], 0) ?>%</div>
                </div>
                <div class="stat-icon" style="background: rgba(139,92,246,0.18); color: #a78bfa;">
                    <i class="bi bi-list-check"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card h-100" style="border-color: rgba(245, 158, 11, 0.35);">
            <div class="d-flex justify-content-between align-items-center">
                <div class="overflow-hidden pe-2">
                    <div class="small text-muted mb-1">Peringkat #1 Saat Ini</div>
                    <?php if ($topGpu): ?>
                        <div class="h5 fw-bold text-truncate mb-0 text-warning"><?= e($topGpu['gpu']['nama_gpu']) ?></div>
                        <div class="small font-mono text-light mt-1">Skor SAW: <?= number_format((float)$topGpu['skor_saw'], 4, '.', '') ?></div>
                    <?php else: ?>
                        <div class="h5 fw-bold mb-0">-</div>
                    <?php endif; ?>
                </div>
                <div class="stat-icon bg-warning-subtle text-warning flex-shrink-0">
                    <i class="bi bi-trophy-fill"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart & Top 5 Ranking Summary -->
<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="tech-card p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h6 fw-bold mb-0"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Perbandingan Skor Akhir SAW</h2>
                <a href="<?= e($baseUrl) ?>/admin/saw_proses.php" class="btn btn-sm btn-outline-primary">Detail Matriks SAW</a>
            </div>
            <div style="height: 280px;">
                <canvas id="dashboardSawChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="tech-card p-4 h-100">
            <h2 class="h6 fw-bold mb-3"><i class="bi bi-award-fill text-warning me-2"></i>Ringkasan Hasil Perhitungan</h2>
            <div class="d-flex flex-column gap-2">
                <?php foreach (array_slice($saw['results'], 0, 5) as $r): ?>
                    <div class="p-2.5 px-3 rounded-3 d-flex justify-content-between align-items-center" style="background: rgba(9,13,22,0.55); border: 1px solid var(--border-subtle);">
                        <div class="d-flex align-items-center gap-2 overflow-hidden">
                            <span class="rank-badge rank-<?= $r['rank'] <= 3 ? $r['rank'] : 'other' ?>" style="width:28px;height:28px;font-size:0.75rem;">#<?= $r['rank'] ?></span>
                            <div class="text-truncate">
                                <div class="small fw-semibold text-truncate"><?= e($r['gpu']['nama_gpu']) ?></div>
                                <div class="text-muted" style="font-size:0.74rem;"><?= e(formatRupiah((int)$r['gpu']['harga_bekas'])) ?></div>
                            </div>
                        </div>
                        <span class="font-mono small fw-bold text-accent"><?= number_format((float)$r['skor_saw'], 4, '.', '') ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Daftar Data GPU Terbaru -->
<div class="tech-card p-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 fw-bold mb-0"><i class="bi bi-clock-history text-info me-2"></i>Data GPU Terbaru</h2>
        <a href="<?= e($baseUrl) ?>/admin/gpu_index.php" class="btn btn-sm btn-outline-light">Kelola Semua GPU</a>
    </div>
    <div class="table-responsive">
        <table class="table table-tech table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Nama GPU</th>
                    <th>Merek</th>
                    <th>Harga Bekas</th>
                    <th>Performa</th>
                    <th>VRAM</th>
                    <th>TDP</th>
                    <th>Kondisi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($recentGpus as $g): ?>
                    <tr>
                        <td class="fw-semibold">
                            <?= e($g['nama_gpu']) ?>
                            <?php if ((int)$g['is_demo'] === 1): ?>
                                <span class="badge bg-info-subtle text-info ms-1" style="font-size:0.65rem;">Demo</span>
                            <?php endif; ?>
                        </td>
                        <td><?= e($g['merek']) ?></td>
                        <td class="font-mono small"><?= e(formatRupiah((int)$g['harga_bekas'])) ?></td>
                        <td class="font-mono"><?= number_format((float)$g['skor_performa'], 0) ?></td>
                        <td class="font-mono"><?= rtrim(rtrim(number_format((float)$g['vram_gb'], 2, '.', ''), '0'), '.') ?> GB</td>
                        <td class="font-mono"><?= (int)$g['tdp_watt'] ?> W</td>
                        <td><span class="badge <?= e(getKondisiBadgeClass((int)$g['kondisi_fisik'])) ?>"><?= e(getKondisiLabel((int)$g['kondisi_fisik'])) ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    renderSawBarChart(
        'dashboardSawChart',
        <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
        <?= json_encode($chartScores) ?>
    );
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
