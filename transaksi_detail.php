<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$id = (int) get('id', 0);
$trx = $id > 0 ? get_transaksi($id) : null;
if (!$trx) {
    flash('danger', 'Transaksi yang Anda cari tidak ditemukan.');
    redirect('transaksi.php');
}

$isIncome = $trx['jenis'] === 'penerimaan';
$pageTitle = 'Detail Transaksi';
$activeMenu = 'transaksi';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">Rincian Catatan</div>
        <h1>Detail Transaksi</h1>
        <p>Informasi lengkap transaksi beserta bukti nota yang tersimpan.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('transaksi.php')) ?>" class="btn btn-soft"><i class="bi bi-arrow-left"></i> Daftar Transaksi</a>
        <a href="<?= e(url('transaksi_form.php?id=' . $id)) ?>" class="btn btn-navy"><i class="bi bi-pencil"></i> Edit Transaksi</a>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-7">
        <div class="card-app">
            <div class="card-body-app">
                <div class="detail-hero">
                    <div>
                        <span class="type-badge <?= e(jenis_class($trx['jenis'])) ?> mb-2">
                            <i class="bi <?= e(jenis_icon($trx['jenis'])) ?>"></i><?= e(jenis_label($trx['jenis'])) ?>
                        </span>
                        <div class="detail-amount <?= $isIncome ? 'amount-positive' : 'amount-negative' ?>">
                            <?= $isIncome ? '+' : '&minus;' ?> <?= e(rupiah($trx['nominal'])) ?>
                        </div>
                        <small class="text-muted-app">Nominal <?= e(jenis_singkat($trx['jenis'])) ?> kas</small>
                    </div>
                    <div class="text-end">
                        <span class="badge-soft" style="font-family:monospace"><?= e($trx['nomor_transaksi']) ?></span>
                        <div class="mt-2 small text-muted-app">ID Transaksi #<?= (int) $trx['id'] ?></div>
                    </div>
                </div>

                <div class="detail-meta">
                    <div class="detail-meta-item">
                        <small>Tanggal Transaksi</small>
                        <strong><?= e(tanggal_id($trx['tanggal'], true)) ?></strong>
                    </div>
                    <div class="detail-meta-item">
                        <small>Jenis Transaksi</small>
                        <strong><?= e(jenis_label($trx['jenis'])) ?></strong>
                    </div>
                    <div class="detail-meta-item">
                        <small>Dicatat Oleh</small>
                        <strong><?= e($trx['user_nama'] ?? 'Administrator') ?></strong>
                    </div>
                    <div class="detail-meta-item">
                        <small>Terakhir Diperbarui</small>
                        <strong><?= $trx['updated_at'] ? e(tanggal_pendek(substr((string) $trx['updated_at'], 0, 10))) . ' &middot; ' . e(date('H:i', strtotime((string) $trx['updated_at']))) : '-' ?></strong>
                    </div>
                </div>

                <div class="divider"></div>
                <small class="d-block text-muted-app text-uppercase fw-bold mb-2" style="font-size:10px;letter-spacing:.8px">Keterangan</small>
                <p class="mb-0" style="font-size:14px;line-height:1.8;color:#3d4b62"><?= nl2br(e($trx['keterangan'])) ?></p>
            </div>
        </div>

        <div class="card-app mt-3">
            <div class="card-body-app">
                <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div>
                        <h3 class="card-title-app">Dampak pada Saldo</h3>
                        <p class="card-subtitle mb-0">Transaksi ini otomatis memperbarui saldo kas dan grafik dashboard.</p>
                    </div>
                    <span class="badge-soft <?= $isIncome ? 'green' : 'red' ?>">
                        <?= $isIncome ? 'Menambah' : 'Mengurangi' ?> saldo <?= e(rupiah($trx['nominal'])) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-5">
        <div class="card-app">
            <div class="card-head">
                <div>
                    <h3 class="card-title-app">Nota Transaksi</h3>
                    <p class="card-subtitle">Bukti pendukung transaksi.</p>
                </div>
                <?php if ($trx['nota']): ?>
                    <a href="<?= e(nota_url($id, true)) ?>" class="btn btn-soft btn-sm"><i class="bi bi-download"></i> Unduh</a>
                <?php endif; ?>
            </div>
            <div class="card-body-app pt-3">
                <?php if (!$trx['nota']): ?>
                    <div class="note-preview">
                        <div class="note-empty">
                            <i class="bi bi-file-earmark-x"></i>
                            <strong class="d-block text-navy mb-1">Belum ada nota</strong>
                            <span>Transaksi ini tidak memiliki lampiran nota.</span>
                            <div class="mt-3">
                                <a href="<?= e(url('transaksi_form.php?id=' . $id)) ?>" class="btn btn-soft btn-sm"><i class="bi bi-paperclip"></i> Lampirkan Nota</a>
                            </div>
                        </div>
                    </div>
                <?php elseif (is_pdf($trx['nota'])): ?>
                    <div class="note-preview">
                        <iframe src="<?= e(nota_url($id)) ?>" title="Nota PDF <?= e($trx['nomor_transaksi']) ?>"></iframe>
                    </div>
                <?php else: ?>
                    <div class="note-preview">
                        <a href="<?= e(nota_url($id)) ?>" target="_blank" title="Buka nota ukuran penuh">
                            <img src="<?= e(nota_url($id)) ?>" alt="Nota transaksi <?= e($trx['nomor_transaksi']) ?>">
                        </a>
                    </div>
                <?php endif; ?>

                <div class="form-actions" style="justify-content:space-between">
                    <form action="<?= e(url('transaksi_hapus.php')) ?>" method="post" id="hapus-detail">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id" value="<?= (int) $id ?>">
                    </form>
                    <button type="button" class="btn btn-danger-soft"
                            data-confirm="Transaksi <?= e($trx['nomor_transaksi']) ?> akan dihapus permanen beserta notanya."
                            data-confirm-title="Hapus transaksi?"
                            data-form="hapus-detail">
                        <i class="bi bi-trash3"></i> Hapus
                    </button>
                    <a href="<?= e(url('transaksi_form.php?id=' . $id)) ?>" class="btn btn-navy"><i class="bi bi-pencil"></i> Edit</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
