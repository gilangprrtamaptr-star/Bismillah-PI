<?php
/**
 * Manajemen Data Kriteria & Bobot (Admin)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();

$pdo = getDB();
$kriteriaList = $pdo->query('SELECT * FROM kriteria ORDER BY id ASC')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid.');
        header('Location: ' . getBaseUrl() . '/admin/kriteria.php');
        exit;
    }

    $kodes   = $_POST['kode'] ?? [];
    $namas   = $_POST['nama_kriteria'] ?? [];
    $atributs = $_POST['atribut'] ?? [];
    $bobots  = $_POST['bobot'] ?? [];

    $errors = [];
    $totalBobot = 0.0;
    $updates = [];

    foreach ($kriteriaList as $k) {
        $kid = (int)$k['id'];
        $kode = trim((string)($kodes[$kid] ?? ''));
        $nama = trim((string)($namas[$kid] ?? ''));
        $atribut = trim((string)($atributs[$kid] ?? ''));
        $bobot = isset($bobots[$kid]) ? (float)$bobots[$kid] : -1.0;

        if ($kode === '' || $nama === '') {
            $errors[] = "Kode dan nama kriteria untuk ID {$kid} tidak boleh kosong.";
        }
        if (!in_array($atribut, ['benefit', 'cost'], true)) {
            $errors[] = "Jenis atribut untuk {$kode} harus Benefit atau Cost.";
        }
        if ($bobot < 0 || $bobot > 100) {
            $errors[] = "Bobot untuk {$kode} harus antara 0 sampai 100%.";
        }

        $totalBobot += $bobot;
        $updates[] = [
            'id'      => $kid,
            'kode'    => $kode,
            'nama'    => $nama,
            'atribut' => $atribut,
            'bobot'   => $bobot,
        ];
    }

    // Validasi total bobot = 100% dengan toleransi floating-point precision
    if (abs($totalBobot - 100.0) >= 0.001) {
        $errors[] = sprintf('Total seluruh bobot kriteria harus tepat 100%% (saat ini: %s%%).', number_format($totalBobot, 2));
    }

    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('UPDATE kriteria SET kode = ?, nama_kriteria = ?, atribut = ?, bobot = ? WHERE id = ?');
            foreach ($updates as $u) {
                $stmt->execute([$u['kode'], $u['nama'], $u['atribut'], $u['bobot'], $u['id']]);
            }
            $pdo->commit();
            setFlash('success', 'Data kriteria dan bobot berhasil diperbarui. Peringkat SAW otomatis terupdate.');
            header('Location: ' . getBaseUrl() . '/admin/kriteria.php');
            exit;
        } catch (Throwable $e) {
            $pdo->rollBack();
            setFlash('danger', 'Gagal menyimpan kriteria: ' . $e->getMessage());
        }
    } else {
        setFlash('danger', implode(' ', $errors));
    }

    // Refresh list
    $kriteriaList = $pdo->query('SELECT * FROM kriteria ORDER BY id ASC')->fetchAll();
}

$pageTitle = 'Data Kriteria & Bobot | Admin TAMAGPU';
$headerTitle = 'Data Kriteria Penilaian';
$headerSubtitle = 'Ubah kode, nama, jenis (Benefit/Cost), dan bobot default kriteria (Total = 100%)';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="tech-card p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Pengaturan Kriteria SAW</h2>
            <p class="small text-muted mb-0">Pastikan jumlah seluruh bobot kriteria bernilai tepat <strong>100%</strong>.</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="small text-muted">Total Bobot:</span>
            <span id="totalWeightBadge" class="badge bg-success font-mono fs-6">100%</span>
        </div>
    </div>

    <div id="weightWarning" class="alert alert-warning small py-2 d-none">
        <i class="bi bi-exclamation-triangle-fill me-1"></i> Total bobot harus tepat 100% sebelum disimpan.
    </div>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

        <div class="table-responsive">
            <table class="table table-tech align-middle mb-3">
                <thead>
                    <tr>
                        <th style="width: 110px;">Kode</th>
                        <th>Nama Kriteria</th>
                        <th style="width: 170px;">Jenis Atribut</th>
                        <th style="width: 150px;">Bobot (%)</th>
                        <th>Kolom Sumber</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($kriteriaList as $k): $kid = (int)$k['id']; ?>
                        <tr>
                            <td>
                                <input type="text" name="kode[<?= $kid ?>]" class="form-control form-control-sm font-mono fw-bold" value="<?= e($k['kode']) ?>" maxlength="10" required>
                            </td>
                            <td>
                                <input type="text" name="nama_kriteria[<?= $kid ?>]" class="form-control form-control-sm" value="<?= e($k['nama_kriteria']) ?>" maxlength="100" required>
                            </td>
                            <td>
                                <select name="atribut[<?= $kid ?>]" class="form-select form-select-sm" required>
                                    <option value="benefit" <?= $k['atribut'] === 'benefit' ? 'selected' : '' ?>>Benefit (Maksimal)</option>
                                    <option value="cost" <?= $k['atribut'] === 'cost' ? 'selected' : '' ?>>Cost (Minimal)</option>
                                </select>
                            </td>
                            <td>
                                <div class="input-group input-group-sm">
                                    <input type="number" name="bobot[<?= $kid ?>]" class="form-control font-mono text-end weight-input" min="0" max="100" step="1" value="<?= (int)round((float)$k['bobot']) ?>" required>
                                    <span class="input-group-text bg-dark border-secondary text-muted">%</span>
                                </div>
                            </td>
                            <td class="font-mono small text-muted"><?= e($k['kolom_sumber']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-end">
            <button type="submit" id="submitWeightBtn" class="btn btn-glow px-4">
                <i class="bi bi-save me-1"></i> Simpan Perubahan Kriteria
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
