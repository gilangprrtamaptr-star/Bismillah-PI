<?php
/**
 * Form Tambah / Edit Data Alternatif GPU (Admin CRUD)
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
requireAdmin();
require_once __DIR__ . '/../includes/saw_engine.php';

$pdo = getDB();
$editId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$isEdit = $editId !== null && $editId !== false && $editId > 0;

$gpu = [
    'nama_gpu'      => '',
    'merek'         => 'NVIDIA',
    'harga_bekas'   => '',
    'skor_performa' => '',
    'vram_gb'       => '',
    'tdp_watt'      => '',
    'kondisi_fisik' => 3,
    'foto_gpu'      => null,
    'is_demo'       => 0,
];

if ($isEdit) {
    $stmt = $pdo->prepare('SELECT * FROM alternatif_gpu WHERE id = ? LIMIT 1');
    $stmt->execute([$editId]);
    $row = $stmt->fetch();
    if (!$row) {
        setFlash('danger', 'Data GPU tidak ditemukan.');
        header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
        exit;
    }
    $gpu = $row;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Token keamanan tidak valid. Silakan muat ulang halaman.';
    } else {
        $namaGpu      = trim((string)($_POST['nama_gpu'] ?? ''));
        $merek        = trim((string)($_POST['merek'] ?? ''));
        $hargaBekas   = filter_input(INPUT_POST, 'harga_bekas', FILTER_VALIDATE_INT);
        $skorPerforma = filter_input(INPUT_POST, 'skor_performa', FILTER_VALIDATE_FLOAT);
        $vramGb       = filter_input(INPUT_POST, 'vram_gb', FILTER_VALIDATE_FLOAT);
        $tdpWatt      = filter_input(INPUT_POST, 'tdp_watt', FILTER_VALIDATE_INT);
        $kondisiFisik = filter_input(INPUT_POST, 'kondisi_fisik', FILTER_VALIDATE_INT);

        if ($namaGpu === '') {
            $errors[] = 'Nama GPU wajib diisi.';
        }
        if ($merek === '') {
            $errors[] = 'Merek GPU wajib dipilih.';
        }
        if ($hargaBekas === false || $hargaBekas === null || $hargaBekas <= 0) {
            $errors[] = 'Harga bekas harus berupa angka lebih besar dari 0.';
        }
        if ($skorPerforma === false || $skorPerforma === null || $skorPerforma <= 0) {
            $errors[] = 'Skor performa gaming harus lebih besar dari 0.';
        }
        if ($vramGb === false || $vramGb === null || $vramGb <= 0) {
            $errors[] = 'Kapasitas VRAM harus lebih besar dari 0.';
        }
        if ($tdpWatt === false || $tdpWatt === null || $tdpWatt <= 0) {
            $errors[] = 'Konsumsi daya (TDP) harus lebih besar dari 0.';
        }
        if ($kondisiFisik === false || $kondisiFisik === null || $kondisiFisik < 1 || $kondisiFisik > 4) {
            $errors[] = 'Kondisi fisik GPU harus bernilai antara 1 sampai 4.';
        }

        // Proses upload foto lokal (opsional)
        $fotoFilename = $gpu['foto_gpu'];
        if (isset($_FILES['foto_gpu']) && $_FILES['foto_gpu']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['foto_gpu'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Gagal mengunggah gambar GPU.';
            } elseif ($file['size'] > 2 * 1024 * 1024) {
                $errors[] = 'Ukuran gambar maksimal 2 MB.';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file['tmp_name']);
                $allowedMime = ['image/jpeg', 'image/png', 'image/webp'];

                if (!in_array($ext, $allowedExt, true) || !in_array($mime, $allowedMime, true)) {
                    $errors[] = 'Format gambar harus JPG, PNG, atau WEBP.';
                } else {
                    $uploadDir = __DIR__ . '/../assets/img/uploads';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }
                    $newName = 'gpu_' . bin2hex(random_bytes(8)) . '.' . $ext;
                    if (move_uploaded_file($file['tmp_name'], $uploadDir . '/' . $newName)) {
                        // Hapus foto lama jika ada
                        if (!empty($fotoFilename)) {
                            $oldPath = $uploadDir . '/' . basename($fotoFilename);
                            if (is_file($oldPath)) {
                                @unlink($oldPath);
                            }
                        }
                        $fotoFilename = $newName;
                    } else {
                        $errors[] = 'Tidak dapat menyimpan file gambar ke folder uploads.';
                    }
                }
            }
        }

        if (empty($errors)) {
            $pdo->beginTransaction();
            try {
                if ($isEdit) {
                    $stmt = $pdo->prepare(
                        'UPDATE alternatif_gpu
                         SET nama_gpu = ?, merek = ?, harga_bekas = ?, skor_performa = ?, vram_gb = ?, tdp_watt = ?, kondisi_fisik = ?, foto_gpu = ?
                         WHERE id = ?'
                    );
                    $stmt->execute([
                        $namaGpu,
                        $merek,
                        $hargaBekas,
                        $skorPerforma,
                        $vramGb,
                        $tdpWatt,
                        $kondisiFisik,
                        $fotoFilename,
                        $editId,
                    ]);
                    syncPenilaianForGpu($pdo, (int)$editId);
                    $msg = 'Data GPU "' . $namaGpu . '" berhasil diperbarui dan matriks SAW telah disinkronkan.';
                } else {
                    $stmt = $pdo->prepare(
                        'INSERT INTO alternatif_gpu (nama_gpu, merek, harga_bekas, skor_performa, vram_gb, tdp_watt, kondisi_fisik, foto_gpu, is_demo)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)'
                    );
                    $stmt->execute([
                        $namaGpu,
                        $merek,
                        $hargaBekas,
                        $skorPerforma,
                        $vramGb,
                        $tdpWatt,
                        $kondisiFisik,
                        $fotoFilename,
                    ]);
                    $newId = (int)$pdo->lastInsertId();
                    syncPenilaianForGpu($pdo, $newId);
                    $msg = 'Data GPU "' . $namaGpu . '" berhasil ditambahkan ke database.';
                }
                $pdo->commit();
                setFlash('success', $msg);
                header('Location: ' . getBaseUrl() . '/admin/gpu_index.php');
                exit;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $errors[] = 'Terjadi kesalahan database: ' . $e->getMessage();
            }
        }

        // Repopulate form values on error
        $gpu['nama_gpu'] = $namaGpu;
        $gpu['merek'] = $merek;
        $gpu['harga_bekas'] = $_POST['harga_bekas'] ?? '';
        $gpu['skor_performa'] = $_POST['skor_performa'] ?? '';
        $gpu['vram_gb'] = $_POST['vram_gb'] ?? '';
        $gpu['tdp_watt'] = $_POST['tdp_watt'] ?? '';
        $gpu['kondisi_fisik'] = $kondisiFisik ?: 3;
    }
}

$pageTitle = ($isEdit ? 'Edit GPU' : 'Tambah GPU Baru') . ' | Admin TAMAGPU';
$headerTitle = $isEdit ? 'Edit Data GPU' : 'Tambah Data GPU Baru';
$headerSubtitle = 'Lengkapi spesifikasi GPU untuk perhitungan metode SAW';

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<div class="mb-3">
    <a href="<?= e($baseUrl) ?>/admin/gpu_index.php" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar GPU
    </a>
</div>

<div class="tech-card p-4" style="max-width: 820px;">
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Periksa kembali input Anda:</div>
            <ul class="mb-0 small">
                <?php foreach ($errors as $err): ?>
                    <li><?= e($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="POST" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

        <div class="row g-3">
            <div class="col-md-8">
                <label for="nama_gpu" class="form-label small fw-semibold">Nama GPU <span class="text-danger">*</span></label>
                <input type="text" class="form-control" id="nama_gpu" name="nama_gpu" placeholder="Contoh: NVIDIA RTX 3060 12GB" value="<?= e($gpu['nama_gpu']) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="merek" class="form-label small fw-semibold">Merek <span class="text-danger">*</span></label>
                <select class="form-select" id="merek" name="merek" required>
                    <?php foreach (['NVIDIA', 'AMD', 'Intel'] as $m): ?>
                        <option value="<?= e($m) ?>" <?= strcasecmp((string)$gpu['merek'], $m) === 0 ? 'selected' : '' ?>><?= e($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-6">
                <label for="harga_bekas" class="form-label small fw-semibold">Harga Bekas (Rp) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-mono" id="harga_bekas" name="harga_bekas" min="1" step="1000" placeholder="Contoh: 2250000" value="<?= e($gpu['harga_bekas']) ?>" required>
            </div>
            <div class="col-md-6">
                <label for="skor_performa" class="form-label small fw-semibold">Skor Performa Gaming (1-100+) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-mono" id="skor_performa" name="skor_performa" min="1" step="0.01" placeholder="Contoh: 78" value="<?= e($gpu['skor_performa']) ?>" required>
            </div>

            <div class="col-md-4">
                <label for="vram_gb" class="form-label small fw-semibold">Kapasitas VRAM (GB) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-mono" id="vram_gb" name="vram_gb" min="1" step="0.5" placeholder="Contoh: 6" value="<?= e($gpu['vram_gb']) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="tdp_watt" class="form-label small fw-semibold">Konsumsi Daya / TDP (Watt) <span class="text-danger">*</span></label>
                <input type="number" class="form-control font-mono" id="tdp_watt" name="tdp_watt" min="1" step="1" placeholder="Contoh: 125" value="<?= e($gpu['tdp_watt']) ?>" required>
            </div>
            <div class="col-md-4">
                <label for="kondisi_fisik" class="form-label small fw-semibold">Kondisi Fisik GPU <span class="text-danger">*</span></label>
                <select class="form-select" id="kondisi_fisik" name="kondisi_fisik" required>
                    <option value="1" <?= (int)$gpu['kondisi_fisik'] === 1 ? 'selected' : '' ?>>1 = Kurang</option>
                    <option value="2" <?= (int)$gpu['kondisi_fisik'] === 2 ? 'selected' : '' ?>>2 = Cukup</option>
                    <option value="3" <?= (int)$gpu['kondisi_fisik'] === 3 ? 'selected' : '' ?>>3 = Baik</option>
                    <option value="4" <?= (int)$gpu['kondisi_fisik'] === 4 ? 'selected' : '' ?>>4 = Sangat Baik / Mulus</option>
                </select>
            </div>

            <div class="col-12">
                <label for="foto_gpu" class="form-label small fw-semibold">Foto GPU (Opsional, JPG/PNG/WEBP maks 2MB)</label>
                <input type="file" class="form-control" id="foto_gpu" name="foto_gpu" accept=".jpg,.jpeg,.png,.webp">
                <?php if ($isEdit): ?>
                    <div class="d-flex align-items-center gap-3 mt-2">
                        <img src="<?= e(getGpuImageUrl($gpu['foto_gpu'], $baseUrl)) ?>" alt="Preview" class="gpu-thumb">
                        <span class="small text-muted">Foto saat ini (kosongkan jika tidak ingin mengubah).</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top border-secondary border-opacity-25">
            <a href="<?= e($baseUrl) ?>/admin/gpu_index.php" class="btn btn-outline-secondary">Batal</a>
            <button type="submit" class="btn btn-glow px-4">
                <i class="bi bi-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Tambah GPU' ?>
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
