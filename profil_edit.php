<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$profil = get_profil();
$fotos = get_foto_produk();
$errors = [];
$data = [
    'nama_usaha' => $profil['nama_usaha'] ?? UMKM_NAME,
    'deskripsi' => $profil['deskripsi'] ?? '',
    'alamat' => $profil['alamat'] ?? '',
    'telepon' => $profil['telepon'] ?? '',
    'email' => $profil['email'] ?? '',
    'instagram' => $profil['instagram'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('profil_edit.php');
    $action = (string) post('action', '');

    if ($action === 'tambah_foto') {
        $caption = trim((string) post('caption', 'Koleksi Sepatu Prohana'));
        if (mb_strlen($caption) > 150) {
            $caption = mb_substr($caption, 0, 150);
        }
        if ($caption === '') {
            $caption = 'Koleksi Sepatu Prohana';
        }

        $files = $_FILES['foto'] ?? null;
        $uploaded = 0;
        $failed = [];
        if ($files && is_array($files['name'])) {
            $count = count($files['name']);
            if ($count > 10) {
                $count = 10;
            }
            $maxOrder = (int) db()->query('SELECT COALESCE(MAX(urutan), 0) FROM foto_produk')->fetchColumn();
            for ($i = 0; $i < $count; $i++) {
                $file = [
                    'name' => $files['name'][$i] ?? '',
                    'type' => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '',
                    'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$i] ?? 0,
                ];
                try {
                    $filename = upload_image($file, 'produk');
                    if ($filename !== null) {
                        $maxOrder++;
                        $stmt = db()->prepare('INSERT INTO foto_produk (file, caption, urutan) VALUES (?, ?, ?)');
                        $stmt->execute([$filename, $caption, $maxOrder]);
                        $uploaded++;
                    }
                } catch (RuntimeException $e) {
                    $failed[] = ($file['name'] ?: 'File') . ': ' . $e->getMessage();
                }
            }
        }

        if ($uploaded > 0) {
            flash('success', $uploaded . ' foto produk berhasil ditambahkan ke galeri.');
            if ($failed) {
                flash('warning', 'Sebagian foto gagal diunggah: ' . e(implode(' ', $failed)));
            }
            redirect('profil_edit.php#foto');
        }
        flash('danger', $failed ? e(implode(' ', $failed)) : 'Pilih minimal satu foto produk untuk diunggah.');
        redirect('profil_edit.php#foto');
    }

    // Simpan profil usaha
    $data['nama_usaha'] = trim((string) post('nama_usaha'));
    $data['deskripsi'] = trim((string) post('deskripsi'));
    $data['alamat'] = trim((string) post('alamat'));
    $data['telepon'] = trim((string) post('telepon'));
    $data['email'] = trim((string) post('email'));
    $data['instagram'] = trim((string) post('instagram'));

    if ($data['nama_usaha'] === '' || mb_strlen($data['nama_usaha']) > 150) {
        $errors['nama_usaha'] = 'Nama usaha wajib diisi dan maksimal 150 karakter.';
    }
    if (mb_strlen($data['deskripsi']) > 5000) {
        $errors['deskripsi'] = 'Deskripsi maksimal 5.000 karakter.';
    }
    if (mb_strlen($data['alamat']) > 255) {
        $errors['alamat'] = 'Alamat maksimal 255 karakter.';
    }
    if (mb_strlen($data['telepon']) > 30) {
        $errors['telepon'] = 'Nomor telepon maksimal 30 karakter.';
    }
    if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Format email tidak valid.';
    }
    if (mb_strlen($data['instagram']) > 100) {
        $errors['instagram'] = 'Nama Instagram maksimal 100 karakter.';
    }

    $newLogo = null;
    if (!$errors) {
        try {
            $newLogo = upload_image($_FILES['logo'] ?? [], 'logo');
        } catch (RuntimeException $e) {
            $errors['logo'] = $e->getMessage();
        }
    }

    if (!$errors) {
        $oldLogo = $profil['logo'] ?? null;
        $logoFinal = $newLogo ?? $oldLogo;
        try {
            $stmt = db()->prepare('UPDATE profil_usaha SET nama_usaha = ?, deskripsi = ?, alamat = ?, telepon = ?, email = ?, instagram = ?, logo = ? WHERE id = ?');
            $stmt->execute([
                $data['nama_usaha'],
                $data['deskripsi'],
                $data['alamat'],
                $data['telepon'],
                $data['email'],
                $data['instagram'],
                $logoFinal,
                (int) $profil['id'],
            ]);
            if ($newLogo !== null && $oldLogo) {
                delete_upload('profil', $oldLogo);
            }
            flash('success', 'Profil usaha <strong>' . e($data['nama_usaha']) . '</strong> berhasil diperbarui.');
            redirect('profil.php');
        } catch (Throwable $e) {
            if ($newLogo) {
                delete_upload('profil', $newLogo);
            }
            error_log('Simpan profil: ' . $e->getMessage());
            $errors['umum'] = 'Profil gagal disimpan. Silakan coba lagi.';
        }
    }
}

$pageTitle = 'Edit Profil Usaha';
$activeMenu = 'profil';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">Pengaturan Usaha</div>
        <h1>Edit Profil Usaha</h1>
        <p>Perbarui identitas, kontak, logo, dan galeri produk yang tampil pada aplikasi serta laporan PDF.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('profil.php')) ?>" class="btn btn-soft"><i class="bi bi-arrow-left"></i> Kembali ke Profil</a>
    </div>
</div>

<?php if (!empty($errors['umum'])): ?>
    <div class="alert app-alert alert-danger"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($errors['umum']) ?></div></div>
<?php endif; ?>

<form method="post" action="<?= e(url('profil_edit.php')) ?>" enctype="multipart/form-data" data-submit-once>
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="simpan_profil">

    <div class="row g-4">
        <div class="col-xl-8">
            <div class="card-app">
                <div class="card-body-app">
                    <div class="form-section-title"><span class="num-badge">1</span> Identitas Usaha</div>
                    <div class="row g-3">
                        <div class="col-md-7">
                            <label for="nama_usaha" class="form-label">Nama UMKM <span class="req">*</span></label>
                            <input type="text" class="form-control<?= isset($errors['nama_usaha']) ? ' is-invalid' : '' ?>"
                                   id="nama_usaha" name="nama_usaha" value="<?= e($data['nama_usaha']) ?>" maxlength="150" required>
                            <?php if (isset($errors['nama_usaha'])): ?><div class="invalid-feedback"><?= e($errors['nama_usaha']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-5">
                            <label for="instagram" class="form-label">Instagram</label>
                            <div class="input-group">
                                <span class="input-group-text">@</span>
                                <input type="text" class="form-control<?= isset($errors['instagram']) ? ' is-invalid' : '' ?>"
                                       id="instagram" name="instagram" value="<?= e(ltrim($data['instagram'], '@')) ?>" maxlength="100"
                                       placeholder="sepatuprohana">
                            </div>
                            <?php if (isset($errors['instagram'])): ?><div class="text-danger small mt-1 fw-semibold"><?= e($errors['instagram']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-12">
                            <label for="deskripsi" class="form-label">Deskripsi usaha</label>
                            <textarea class="form-control<?= isset($errors['deskripsi']) ? ' is-invalid' : '' ?>"
                                      id="deskripsi" name="deskripsi" rows="6" maxlength="5000"
                                      placeholder="Ceritakan keunggulan dan sejarah singkat usaha..."><?= e($data['deskripsi']) ?></textarea>
                            <?php if (isset($errors['deskripsi'])): ?><div class="invalid-feedback"><?= e($errors['deskripsi']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-section-title mt-4"><span class="num-badge">2</span> Kontak &amp; Alamat</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="alamat" class="form-label">Alamat lengkap</label>
                            <textarea class="form-control<?= isset($errors['alamat']) ? ' is-invalid' : '' ?>"
                                      id="alamat" name="alamat" rows="2" maxlength="255"
                                      placeholder="Jalan, nomor, kelurahan, kecamatan, kota"><?= e($data['alamat']) ?></textarea>
                            <?php if (isset($errors['alamat'])): ?><div class="invalid-feedback"><?= e($errors['alamat']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="telepon" class="form-label">Telepon / WhatsApp</label>
                            <input type="text" class="form-control<?= isset($errors['telepon']) ? ' is-invalid' : '' ?>"
                                   id="telepon" name="telepon" value="<?= e($data['telepon']) ?>" maxlength="30"
                                   placeholder="08xx xxxx xxxx">
                            <?php if (isset($errors['telepon'])): ?><div class="invalid-feedback"><?= e($errors['telepon']) ?></div><?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="email" class="form-label">Email</label>
                            <input type="email" class="form-control<?= isset($errors['email']) ? ' is-invalid' : '' ?>"
                                   id="email" name="email" value="<?= e($data['email']) ?>" maxlength="100"
                                   placeholder="halo@sepatuprohana.com">
                            <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
                        </div>
                    </div>

                    <div class="form-actions">
                        <a href="<?= e(url('profil.php')) ?>" class="btn btn-outline-soft">Batal</a>
                        <button type="submit" class="btn btn-navy btn-lg"><i class="bi bi-check2-circle"></i> Simpan Profil</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card-app">
                <div class="card-body-app">
                    <div class="form-section-title"><span class="num-badge">3</span> Logo Usaha</div>
                    <div class="text-center mb-3">
                        <img src="<?= e(logo_url($profil)) ?>" alt="Logo usaha" data-image-preview
                             style="width:130px;height:130px;object-fit:contain;border-radius:28px;border:1px solid var(--line);background:#fff;padding:8px">
                    </div>
                    <div class="upload-box">
                        <input type="file" name="logo" id="logoInput" accept=".jpg,.jpeg,.png,.webp" data-image-input>
                        <i class="bi bi-image"></i>
                        <strong>Ganti logo usaha</strong>
                        <span>JPG, PNG, atau WEBP &middot; maksimal 3 MB</span>
                    </div>
                    <?php if (!empty($errors['logo'])): ?><div class="text-danger small mt-2 fw-semibold"><?= e($errors['logo']) ?></div><?php endif; ?>
                    <div class="box-note mt-3">
                        <i class="bi bi-lightbulb-fill"></i>
                        <span>Gunakan logo persegi dengan latar transparan atau putih agar tampil optimal di sidebar dan laporan PDF.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<div class="card-app mt-4" id="foto">
    <div class="card-head">
        <div>
            <h3 class="card-title-app">Galeri Foto Produk</h3>
            <p class="card-subtitle">Unggah hingga 10 foto sekaligus. Foto akan tampil pada halaman profil usaha.</p>
        </div>
        <span class="badge-soft gold"><i class="bi bi-images"></i> <?= count($fotos) ?> foto</span>
    </div>
    <div class="card-body-app">
        <form method="post" action="<?= e(url('profil_edit.php')) ?>" enctype="multipart/form-data" data-submit-once class="mb-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="tambah_foto">
            <div class="row g-3 align-items-end">
                <div class="col-md-5">
                    <label for="foto" class="form-label">Pilih foto produk</label>
                    <input type="file" class="form-control" id="foto" name="foto[]" accept=".jpg,.jpeg,.png,.webp" multiple required
                           data-file-name="#fotoLabel" data-empty-label="Pilih foto produk">
                    <div class="form-text" id="fotoLabel">Pilih foto produk</div>
                </div>
                <div class="col-md-4">
                    <label for="caption" class="form-label">Keterangan foto</label>
                    <input type="text" class="form-control" id="caption" name="caption" maxlength="150"
                           value="Koleksi Sepatu Prohana" placeholder="Contoh: Sepatu kulit pria">
                </div>
                <div class="col-md-3">
                    <button type="submit" class="btn btn-navy w-100"><i class="bi bi-cloud-arrow-up"></i> Unggah Foto</button>
                </div>
            </div>
        </form>

        <?php if (!$fotos): ?>
            <div class="empty-state py-4">
                <div class="empty-icon"><i class="bi bi-camera"></i></div>
                <h5>Galeri masih kosong</h5>
                <p>Unggah foto produk sepatu untuk melengkapi profil usaha.</p>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($fotos as $foto): ?>
                    <div class="product-card">
                        <div class="product-media">
                            <img src="<?= e(profil_image_url($foto['file'], 'produk-1.jpg')) ?>" alt="<?= e($foto['caption'] ?: 'Foto produk') ?>" loading="lazy">
                        </div>
                        <form action="<?= e(url('foto_hapus.php')) ?>" method="post" id="hapus-edit-foto-<?= (int) $foto['id'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $foto['id'] ?>">
                        </form>
                        <button type="button" class="product-delete" title="Hapus foto"
                                data-confirm="Foto produk ini akan dihapus dari galeri."
                                data-confirm-title="Hapus foto produk?"
                                data-form="hapus-edit-foto-<?= (int) $foto['id'] ?>">
                            <i class="bi bi-trash3"></i>
                        </button>
                        <div class="product-caption">
                            <span><?= e($foto['caption'] ?: 'Koleksi Sepatu Prohana') ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
