<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$profil = get_profil();
$fotos = get_foto_produk();
$nama = $profil['nama_usaha'] ?? UMKM_NAME;
$alamat = $profil['alamat'] ?? '-';
$telepon = $profil['telepon'] ?? '-';
$email = $profil['email'] ?? '-';
$instagram = $profil['instagram'] ?? '-';

$pageTitle = 'Profil Usaha';
$activeMenu = 'profil';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">Identitas UMKM</div>
        <h1>Profil Usaha</h1>
        <p>Informasi resmi <?= e($nama) ?> yang digunakan pada aplikasi dan laporan PDF.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('profil_edit.php')) ?>" class="btn btn-navy"><i class="bi bi-pencil-square"></i> Edit Profil</a>
    </div>
</div>

<div class="profile-cover">
    <div class="profile-cover-label">
        <small>UMKM Sepatu</small>
        <strong><?= e($nama) ?></strong>
    </div>
</div>

<div class="card-app profile-card">
    <div class="profile-ident">
        <div class="profile-logo">
            <img src="<?= e(logo_url($profil)) ?>" alt="Logo <?= e($nama) ?>">
        </div>
        <div class="profile-ident-copy flex-grow-1">
            <h2><?= e($nama) ?></h2>
            <p><i class="bi bi-geo-alt"></i> <?= e($alamat) ?></p>
        </div>
        <div class="d-flex gap-2 flex-wrap pb-1">
            <span class="badge-soft gold"><i class="bi bi-images"></i> <?= count($fotos) ?> foto produk</span>
            <span class="badge-soft green"><i class="bi bi-patch-check"></i> Terverifikasi</span>
        </div>
    </div>
    <div class="profile-body">
        <div class="row g-4">
            <div class="col-lg-7">
                <h3 class="card-title-app mb-2">Tentang Usaha</h3>
                <p class="profile-description"><?= nl2br(e($profil['deskripsi'] ?? '-')) ?></p>
            </div>
            <div class="col-lg-5">
                <h3 class="card-title-app mb-3">Informasi Kontak</h3>
                <div class="row g-2">
                    <div class="col-12">
                        <div class="info-tile">
                            <span class="it-icon"><i class="bi bi-geo-alt-fill"></i></span>
                            <div>
                                <small>Alamat Usaha</small>
                                <span><?= e($alamat) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="info-tile">
                            <span class="it-icon"><i class="bi bi-telephone-fill"></i></span>
                            <div>
                                <small>Telepon / WhatsApp</small>
                                <span><?= e($telepon) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="info-tile">
                            <span class="it-icon"><i class="bi bi-envelope-fill"></i></span>
                            <div>
                                <small>Email</small>
                                <span><?= e($email) ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="col-12">
                        <div class="info-tile">
                            <span class="it-icon"><i class="bi bi-instagram"></i></span>
                            <div>
                                <small>Instagram</small>
                                <span><?= e($instagram) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="d-flex gap-2 mt-3 flex-wrap">
                    <?php if ($telepon !== '-' && $telepon !== ''): ?>
                        <a href="tel:<?= e(preg_replace('/[^0-9+]/', '', $telepon)) ?>" class="btn btn-soft btn-sm"><i class="bi bi-telephone"></i> Hubungi</a>
                    <?php endif; ?>
                    <?php if ($alamat !== '-' && $alamat !== ''): ?>
                        <a href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(urlencode($alamat)) ?>" target="_blank" rel="noopener" class="btn btn-outline-soft btn-sm"><i class="bi bi-map"></i> Lihat Peta</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="divider"></div>

        <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
            <div>
                <h3 class="card-title-app">Galeri Produk Sepatu</h3>
                <p class="card-subtitle">Koleksi produk unggulan <?= e($nama) ?>.</p>
            </div>
            <a href="<?= e(url('profil_edit.php#foto')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-plus-lg"></i> Tambah Foto</a>
        </div>

        <?php if (!$fotos): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-images"></i></div>
                <h5>Belum ada foto produk</h5>
                <p>Tambahkan foto produk agar profil usaha terlihat lebih menarik.</p>
                <a href="<?= e(url('profil_edit.php#foto')) ?>" class="btn btn-navy btn-sm"><i class="bi bi-upload"></i> Unggah Foto</a>
            </div>
        <?php else: ?>
            <div class="product-grid">
                <?php foreach ($fotos as $foto): ?>
                    <div class="product-card">
                        <div class="product-media">
                            <img src="<?= e(profil_image_url($foto['file'], 'produk-1.jpg')) ?>" alt="<?= e($foto['caption'] ?: 'Foto produk sepatu') ?>" loading="lazy">
                        </div>
                        <form action="<?= e(url('foto_hapus.php')) ?>" method="post" id="hapus-foto-<?= (int) $foto['id'] ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $foto['id'] ?>">
                        </form>
                        <button type="button" class="product-delete" title="Hapus foto"
                                data-confirm="Foto produk ini akan dihapus dari galeri profil usaha."
                                data-confirm-title="Hapus foto produk?"
                                data-form="hapus-foto-<?= (int) $foto['id'] ?>">
                            <i class="bi bi-trash3"></i>
                        </button>
                        <div class="product-caption">
                            <span><?= e($foto['caption'] ?: 'Koleksi Sepatu Prohana') ?></span>
                            <i class="bi bi-image text-gold"></i>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
