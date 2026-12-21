<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$id = (int) get('id', 0);
$isEdit = $id > 0;
$existing = null;

if ($isEdit) {
    $existing = get_transaksi($id);
    if (!$existing) {
        flash('danger', 'Transaksi yang Anda cari tidak ditemukan.');
        redirect('transaksi.php');
    }
}

$errors = [];
$data = [
    'jenis' => $existing['jenis'] ?? 'penerimaan',
    'tanggal' => $existing['tanggal'] ?? date('Y-m-d'),
    'keterangan' => $existing['keterangan'] ?? '',
    'nominal' => $existing ? (string) (float) $existing['nominal'] : '',
    'nota' => $existing['nota'] ?? null,
];
$nomorLama = $existing['nomor_transaksi'] ?? '';
$hapusNota = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf($isEdit ? 'transaksi_form.php?id=' . $id : 'transaksi_form.php');

    $data['jenis'] = (string) post('jenis', 'penerimaan');
    $data['tanggal'] = trim((string) post('tanggal'));
    $data['keterangan'] = trim((string) post('keterangan'));
    $data['nominal'] = (string) post('nominal');
    $hapusNota = (bool) post('remove_nota', false);

    if (!jenis_valid($data['jenis'])) {
        $errors['jenis'] = 'Pilih jenis transaksi penerimaan atau pengeluaran.';
    }
    if (!valid_date($data['tanggal'])) {
        $errors['tanggal'] = 'Tanggal transaksi tidak valid.';
    } elseif ($data['tanggal'] < '2000-01-01') {
        $errors['tanggal'] = 'Tanggal transaksi terlalu lama.';
    }
    $keteranganLength = mb_strlen($data['keterangan']);
    if ($keteranganLength < 3) {
        $errors['keterangan'] = 'Keterangan minimal 3 karakter.';
    } elseif ($keteranganLength > 255) {
        $errors['keterangan'] = 'Keterangan maksimal 255 karakter.';
    }
    $nominal = parse_rupiah($data['nominal']);
    if ($nominal <= 0) {
        $errors['nominal'] = 'Nominal harus lebih dari Rp 0.';
    } elseif ($nominal > 999999999999) {
        $errors['nominal'] = 'Nominal terlalu besar.';
    }

    $newNota = null;
    if (!$errors) {
        try {
            $newNota = upload_nota($_FILES['nota'] ?? [], null);
        } catch (RuntimeException $e) {
            $errors['nota'] = $e->getMessage();
        }
    }

    if (!$errors) {
        $oldNota = $existing['nota'] ?? null;
        $notaFinal = $oldNota;

        if ($newNota !== null) {
            $notaFinal = $newNota;
        } elseif ($hapusNota) {
            $notaFinal = null;
        }

        $needNewNumber = !$isEdit
            || $data['jenis'] !== $existing['jenis']
            || $data['tanggal'] !== $existing['tanggal'];

        try {
            $saved = false;
            $lastError = null;
            $attempts = 0;

            while (!$saved && $attempts < 4) {
                $attempts++;
                $nomor = $needNewNumber ? generate_nomor($data['jenis'], $data['tanggal']) : $nomorLama;
                try {
                    if ($isEdit) {
                        $stmt = db()->prepare('UPDATE transaksi SET nomor_transaksi = ?, tanggal = ?, jenis = ?, keterangan = ?, nominal = ?, nota = ? WHERE id = ?');
                        $stmt->execute([
                            $nomor,
                            $data['tanggal'],
                            $data['jenis'],
                            $data['keterangan'],
                            $nominal,
                            $notaFinal,
                            $id,
                        ]);
                    } else {
                        $stmt = db()->prepare('INSERT INTO transaksi (nomor_transaksi, tanggal, jenis, keterangan, nominal, nota, user_id) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $stmt->execute([
                            $nomor,
                            $data['tanggal'],
                            $data['jenis'],
                            $data['keterangan'],
                            $nominal,
                            $notaFinal,
                            (int) ($_SESSION['user_id'] ?? 0) ?: null,
                        ]);
                        $id = (int) db()->lastInsertId();
                    }
                    $saved = true;
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000' && str_contains($e->getMessage(), 'nomor_transaksi')) {
                        $lastError = $e;
                        $needNewNumber = true;
                        continue;
                    }
                    throw $e;
                }
            }

            if (!$saved) {
                throw $lastError ?: new RuntimeException('Nomor transaksi tidak dapat dibuat.');
            }

            if ($newNota !== null && $oldNota) {
                delete_upload('nota', $oldNota);
            } elseif ($hapusNota && $oldNota && $newNota === null) {
                delete_upload('nota', $oldNota);
            }

            flash('success', 'Transaksi <strong>' . e($nomor) . '</strong> berhasil ' . ($isEdit ? 'diperbarui' : 'disimpan') . '. Saldo kas telah diperbarui.');
            redirect('transaksi_detail.php?id=' . $id);
        } catch (Throwable $e) {
            if (APP_DEBUG) {
                $errors['umum'] = 'Gagal menyimpan transaksi: ' . $e->getMessage();
            } else {
                $errors['umum'] = 'Transaksi gagal disimpan. Silakan coba lagi.';
            }
            error_log('Simpan transaksi: ' . $e->getMessage());
            if ($newNota) {
                delete_upload('nota', $newNota);
            }
        }
    }
}

$pageTitle = $isEdit ? 'Edit Transaksi' : 'Tambah Transaksi';
$activeMenu = 'transaksi';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow"><?= $isEdit ? 'Perbarui Catatan' : 'Catatan Baru' ?></div>
        <h1><?= $isEdit ? 'Edit Transaksi' : 'Tambah Transaksi' ?></h1>
        <p><?= $isEdit ? 'Perbarui data transaksi kas yang sudah tercatat.' : 'Catat penerimaan atau pengeluaran kas baru. Nomor transaksi akan dibuat otomatis.' ?></p>
    </div>
    <div class="page-actions">
        <a href="<?= e($isEdit ? url('transaksi_detail.php?id=' . $id) : url('transaksi.php')) ?>" class="btn btn-soft">
            <i class="bi bi-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<?php if (!empty($errors['umum'])): ?>
    <div class="alert app-alert alert-danger" role="alert">
        <i class="bi bi-exclamation-octagon-fill"></i>
        <div><?= e($errors['umum']) ?></div>
    </div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data"
      action="<?= e($isEdit ? url('transaksi_form.php?id=' . $id) : url('transaksi_form.php')) ?>"
      data-submit-once>
    <?= csrf_field() ?>

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-app">
                <div class="card-body-app">
                    <div class="form-section-title"><span class="num-badge">1</span> Informasi Transaksi</div>

                    <div class="mb-4">
                        <label class="form-label d-block">Jenis transaksi <span class="req">*</span></label>
                        <div class="type-picker">
                            <label class="type-option in">
                                <input type="radio" name="jenis" value="penerimaan" <?= $data['jenis'] === 'penerimaan' ? 'checked' : '' ?>>
                                <span class="type-box">
                                    <i class="bi bi-arrow-down-left-circle-fill"></i>
                                    <span>
                                        <strong>Penerimaan Kas</strong>
                                        <small>Uang masuk, penjualan, modal</small>
                                    </span>
                                </span>
                            </label>
                            <label class="type-option out">
                                <input type="radio" name="jenis" value="pengeluaran" <?= $data['jenis'] === 'pengeluaran' ? 'checked' : '' ?>>
                                <span class="type-box">
                                    <i class="bi bi-arrow-up-right-circle-fill"></i>
                                    <span>
                                        <strong>Pengeluaran Kas</strong>
                                        <small>Bahan baku, operasional, gaji</small>
                                    </span>
                                </span>
                            </label>
                        </div>
                        <?php if (!empty($errors['jenis'])): ?><div class="text-danger small mt-2 fw-semibold"><?= e($errors['jenis']) ?></div><?php endif; ?>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="tanggal" class="form-label">Tanggal transaksi <span class="req">*</span></label>
                            <input type="date" class="form-control<?= isset($errors['tanggal']) ? ' is-invalid' : '' ?>"
                                   id="tanggal" name="tanggal" value="<?= e($data['tanggal']) ?>" required>
                            <?php if (isset($errors['tanggal'])): ?><div class="invalid-feedback"><?= e($errors['tanggal']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="nomor" class="form-label">Nomor transaksi</label>
                            <input type="text" class="form-control bg-soft" id="nomor"
                                   value="<?= $isEdit ? e($nomorLama) : 'Dibuat otomatis saat disimpan' ?>" readonly>
                            <div class="form-text"><i class="bi bi-magic"></i> Nomor unik dibuat otomatis oleh sistem.</div>
                        </div>
                        <div class="col-12">
                            <label for="keterangan" class="form-label">Keterangan transaksi <span class="req">*</span></label>
                            <textarea class="form-control<?= isset($errors['keterangan']) ? ' is-invalid' : '' ?>"
                                      id="keterangan" name="keterangan" rows="4" minlength="3" maxlength="255" required
                                      placeholder="Contoh: Penjualan sepatu kulit pria model Derby"><?= e($data['keterangan']) ?></textarea>
                            <?php if (isset($errors['keterangan'])): ?>
                                <div class="invalid-feedback"><?= e($errors['keterangan']) ?></div>
                            <?php else: ?>
                                <div class="form-text">Tuliskan keterangan yang jelas agar mudah ditelusuri pada laporan.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-7">
                            <label for="nominal" class="form-label">Nominal transaksi <span class="req">*</span></label>
                            <div class="currency-field">
                                <span class="currency-prefix">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control<?= isset($errors['nominal']) ? ' is-invalid' : '' ?>"
                                       id="nominal" name="nominal" value="<?= e($data['nominal']) ?>" data-currency
                                       placeholder="0" required autocomplete="off">
                            </div>
                            <?php if (isset($errors['nominal'])): ?><div class="text-danger small mt-2 fw-semibold"><?= e($errors['nominal']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-5 d-flex align-items-end">
                            <div class="box-note w-100">
                                <i class="bi bi-info-circle-fill"></i>
                                <span>Penerimaan menambah saldo kas, pengeluaran mengurangi saldo kas secara otomatis.</span>
                            </div>
                        </div>
                    </div>

                    <div class="form-section-title mt-4"><span class="num-badge">2</span> Bukti Nota <span class="text-muted-app fw-normal" style="font-size:11px">(opsional)</span></div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <div class="upload-box">
                                <input type="file" name="nota" id="nota" accept=".jpg,.jpeg,.png,.webp,.pdf"
                                       data-file-preview="#newNotaPreview">
                                <i class="bi bi-cloud-arrow-up"></i>
                                <strong>Unggah foto atau PDF nota</strong>
                                <span>Klik area ini untuk memilih file &middot; maksimal 5 MB</span>
                            </div>
                            <div class="upload-preview d-none" id="newNotaPreview">
                                <img src="" alt="Pratinjau nota baru">
                                <span class="file-glyph d-none"><i class="bi bi-file-earmark-pdf"></i></span>
                                <div>
                                    <strong class="d-block" style="font-size:12px" data-preview-name>File nota</strong>
                                    <small>Pratinjau file yang akan diunggah.</small>
                                </div>
                            </div>
                            <?php if (!empty($errors['nota'])): ?><div class="text-danger small mt-2 fw-semibold"><?= e($errors['nota']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-5">
                            <?php if ($isEdit && $data['nota']): ?>
                                <div class="upload-preview">
                                    <?php if (is_pdf($data['nota'])): ?>
                                        <span class="file-glyph"><i class="bi bi-file-earmark-pdf"></i></span>
                                    <?php else: ?>
                                        <img src="<?= e(nota_url($id)) ?>" alt="Nota saat ini">
                                    <?php endif; ?>
                                    <div class="flex-grow-1">
                                        <strong class="d-block" style="font-size:12px">Nota tersimpan</strong>
                                        <small><?= e($data['nota']) ?></small>
                                        <div class="mt-1">
                                            <a href="<?= e(nota_url($id)) ?>" target="_blank" class="small fw-bold">Lihat nota</a>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="remove_nota" value="1" id="remove_nota" <?= $hapusNota ? 'checked' : '' ?>>
                                    <label class="form-check-label small" for="remove_nota">Hapus nota saat ini</label>
                                </div>
                            <?php else: ?>
                                <div class="box-note h-100">
                                    <i class="bi bi-paperclip"></i>
                                    <span>Nota membantu verifikasi transaksi. Format yang didukung: JPG, PNG, WEBP, dan PDF.</span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="<?= e($isEdit ? url('transaksi_detail.php?id=' . $id) : url('transaksi.php')) ?>" class="btn btn-outline-soft">Batal</a>
                        <button type="submit" class="btn btn-navy btn-lg">
                            <i class="bi bi-check2-circle"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Transaksi' ?>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-app">
                <div class="card-body-app">
                    <h3 class="card-title-app mb-3">Panduan Singkat</h3>
                    <div class="quick-stat">
                        <div class="qs-label"><span class="qs-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-arrow-down-left"></i></span> Penerimaan</div>
                        <span class="badge-soft green">Menambah saldo</span>
                    </div>
                    <div class="quick-stat">
                        <div class="qs-label"><span class="qs-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-arrow-up-right"></i></span> Pengeluaran</div>
                        <span class="badge-soft red">Mengurangi saldo</span>
                    </div>
                    <div class="divider"></div>
                    <ul class="mb-0 ps-3" style="font-size:11.5px;color:#6b7890;line-height:2">
                        <li>Nomor transaksi dibuat otomatis dan tidak dapat diubah manual.</li>
                        <li>Nota dapat berupa foto atau dokumen PDF.</li>
                        <li>Pastikan nominal dan tanggal sudah benar sebelum menyimpan.</li>
                        <li>Saldo dan grafik diperbarui seketika setelah transaksi disimpan.</li>
                    </ul>
                </div>
            </div>

            <?php if ($isEdit): ?>
                <div class="card-app mt-3">
                    <div class="card-body-app">
                        <h3 class="card-title-app mb-2">Zona Hapus</h3>
                        <p class="card-subtitle mb-3">Menghapus transaksi akan mengubah saldo kas dan grafik secara permanen.</p>
                        <form action="<?= e(url('transaksi_hapus.php')) ?>" method="post" id="hapus-transaksi">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $id ?>">
                        </form>
                        <button type="button" class="btn btn-danger-soft w-100"
                                data-confirm="Transaksi <?= e($nomorLama) ?> akan dihapus permanen. Tindakan ini tidak dapat dibatalkan."
                                data-confirm-title="Hapus transaksi?"
                                data-form="hapus-transaksi">
                            <i class="bi bi-trash3"></i> Hapus Transaksi
                        </button>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</form>

<?php include __DIR__ . '/includes/footer.php'; ?>
