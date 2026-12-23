<?php
/**
 * Halaman Perhitungan Metode SAW Transparan (Admin)
 * Menampilkan Matriks X, Bobot W, Matriks Normalisasi R, Nilai Preferensi Vi, dan Ranking.
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/saw_engine.php';

$pdo = getDB();
$saw = calculateSAW($pdo);
$kriteria = $saw['kriteria'];
$topGpu = $saw['top_gpu'];

$pageTitle = 'Perhitungan Metode SAW | Admin TAMAGPU';
$headerTitle = 'Proses Perhitungan Metode SAW';
$headerSubtitle = 'Transparansi Matriks Keputusan (X), Normalisasi (R), Nilai Preferensi (Vi), dan Ranking';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!-- Highlight Rekomendasi Utama -->
<?php if ($topGpu): ?>
    <div class="winner-card p-4 mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-warning text-dark fw-bold mb-2">
                    <i class="bi bi-trophy-fill me-1"></i> Rekomendasi Utama (Peringkat 1)
                </span>
                <h2 class="h4 fw-bold mb-1"><?= e($topGpu['gpu']['nama_gpu']) ?></h2>
                <p class="small text-light opacity-75 mb-0"><?= e($saw['explanation']) ?></p>
            </div>
            <div class="text-md-end flex-shrink-0">
                <div class="small text-muted">Nilai Preferensi Tertinggi</div>
                <div class="display-6 fw-bold font-mono text-warning mb-0"><?= number_format((float)$topGpu['skor_saw'], 4, '.', '') ?></div>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- 1. Bobot Kriteria (W) -->
<div class="tech-card p-4 mb-4">
    <h3 class="h6 fw-bold mb-3"><i class="bi bi-sliders text-primary me-2"></i>1. Bobot Kriteria (W) &amp; Nilai Ekstrem (Min / Max)</h3>
    <div class="table-responsive">
        <table class="table table-tech align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Kriteria</th>
                    <th>Jenis</th>
                    <th class="text-end">Bobot (%)</th>
                    <th class="text-end">Bobot Desimal (Wj)</th>
                    <th class="text-end">Min(Xij)</th>
                    <th class="text-end">Max(Xij)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($kriteria as $k): $kid = (int)$k['id']; ?>
                    <tr>
                        <td class="font-mono fw-bold"><?= e($k['kode']) ?></td>
                        <td><?= e($k['nama_kriteria']) ?></td>
                        <td>
                            <span class="badge <?= $k['atribut'] === 'benefit' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                <?= ucfirst(e($k['atribut'])) ?>
                            </span>
                        </td>
                        <td class="text-end font-mono"><?= number_format((float)$k['bobot_aktif'], 0) ?>%</td>
                        <td class="text-end font-mono text-info"><?= number_format((float)$k['bobot_desimal'], 2, '.', '') ?></td>
                        <td class="text-end font-mono small"><?= number_format((float)($saw['extrema'][$kid]['min'] ?? 0), 2, '.', ',') ?></td>
                        <td class="text-end font-mono small"><?= number_format((float)($saw['extrema'][$kid]['max'] ?? 0), 2, '.', ',') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 2. Matriks Keputusan Awal (X) -->
<div class="tech-card p-4 mb-4">
    <h3 class="h6 fw-bold mb-3"><i class="bi bi-grid-3x3-gap text-primary me-2"></i>2. Matriks Keputusan Awal (X)</h3>
    <div class="table-responsive">
        <table class="table table-tech table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Alternatif GPU</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="text-end"><?= e($k['kode']) ?> (<?= e($k['nama_kriteria']) ?>)</th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($saw['alternatif'] as $alt): $aid = (int)$alt['id']; ?>
                    <tr>
                        <td class="fw-semibold"><?= e($alt['nama_gpu']) ?></td>
                        <?php foreach ($kriteria as $k): $kid = (int)$k['id']; $val = $saw['matrix_x'][$aid][$kid] ?? 0.0; ?>
                            <td class="text-end font-mono small">
                                <?= $k['kolom_sumber'] === 'harga_bekas' ? e(formatRupiah($val)) : number_format($val, 2, '.', ',') ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 3. Matriks Normalisasi (R) -->
<div class="tech-card p-4 mb-4">
    <h3 class="h6 fw-bold mb-1"><i class="bi bi-table text-info me-2"></i>3. Matriks Normalisasi (R)</h3>
    <p class="small text-muted mb-3">Benefit: <code>Rij = Xij / Max(Xij)</code> &bull; Cost: <code>Rij = Min(Xij) / Xij</code></p>
    <div class="table-responsive">
        <table class="table table-tech table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Alternatif GPU</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="text-end"><?= e($k['kode']) ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($saw['alternatif'] as $alt): $aid = (int)$alt['id']; ?>
                    <tr>
                        <td class="fw-semibold"><?= e($alt['nama_gpu']) ?></td>
                        <?php foreach ($kriteria as $k): $kid = (int)$k['id']; $rij = $saw['matrix_r'][$aid][$kid] ?? 0.0; ?>
                            <td class="text-end font-mono text-info"><?= number_format($rij, 4, '.', '') ?></td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- 4. Nilai Preferensi Akhir (Vi) & Ranking Lengkap -->
<div class="tech-card p-4">
    <h3 class="h6 fw-bold mb-1"><i class="bi bi-trophy text-warning me-2"></i>4. Nilai Preferensi Akhir (Vi = &Sigma; Wj &times; Rij) &amp; Peringkat</h3>
    <p class="small text-muted mb-3">Diurutkan dari nilai preferensi tertinggi ke terendah.</p>
    <div class="table-responsive">
        <table class="table table-tech table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>Peringkat</th>
                    <th>Nama GPU</th>
                    <?php foreach ($kriteria as $k): ?>
                        <th class="text-end">W&times;R (<?= e($k['kode']) ?>)</th>
                    <?php endforeach; ?>
                    <th class="text-end">Nilai Preferensi (Vi)</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($saw['results'] as $row): ?>
                    <tr>
                        <td>
                            <span class="rank-badge rank-<?= $row['rank'] <= 3 ? $row['rank'] : 'other' ?>">#<?= $row['rank'] ?></span>
                        </td>
                        <td class="fw-semibold"><?= e($row['gpu']['nama_gpu']) ?></td>
                        <?php foreach ($kriteria as $k): $kid = (int)$k['id']; ?>
                            <td class="text-end font-mono small text-muted">
                                <?= number_format((float)($row['contributions'][$kid] ?? 0), 4, '.', '') ?>
                            </td>
                        <?php endforeach; ?>
                        <td class="text-end font-mono fw-bold text-warning">
                            <?= number_format((float)$row['skor_saw'], 4, '.', '') ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
