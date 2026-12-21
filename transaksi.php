<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$q = trim((string) get('q', ''));
$jenis = (string) get('jenis', '');
if (!jenis_valid($jenis)) {
    $jenis = '';
}
$dari = (string) get('dari', '');
$sampai = (string) get('sampai', '');
if (!valid_date($dari)) {
    $dari = '';
}
if (!valid_date($sampai)) {
    $sampai = '';
}
if ($dari !== '' && $sampai !== '' && $dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$conditions = [];
$params = [];
if ($q !== '') {
    $conditions[] = '(nomor_transaksi LIKE ? OR keterangan LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if ($jenis !== '') {
    $conditions[] = 'jenis = ?';
    $params[] = $jenis;
}
if ($dari !== '') {
    $conditions[] = 'tanggal >= ?';
    $params[] = $dari;
}
if ($sampai !== '') {
    $conditions[] = 'tanggal <= ?';
    $params[] = $sampai;
}
$where = $conditions ? ' WHERE ' . implode(' AND ', $conditions) : '';

$countStmt = db()->prepare('SELECT COUNT(*) FROM transaksi' . $where);
$countStmt->execute($params);
$totalRows = (int) $countStmt->fetchColumn();

$sumStmt = db()->prepare("SELECT
        COALESCE(SUM(CASE WHEN jenis = 'penerimaan' THEN nominal ELSE 0 END), 0) AS masuk,
        COALESCE(SUM(CASE WHEN jenis = 'pengeluaran' THEN nominal ELSE 0 END), 0) AS keluar
    FROM transaksi" . $where);
$sumStmt->execute($params);
$sums = $sumStmt->fetch() ?: ['masuk' => 0, 'keluar' => 0];

$perPage = 10;
$totalPages = max(1, (int) ceil($totalRows / $perPage));
$page = max(1, (int) get('page', 1));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataStmt = db()->prepare('SELECT * FROM transaksi' . $where . ' ORDER BY tanggal DESC, id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$dataStmt->execute($params);
$transaksi = $dataStmt->fetchAll();

$hasFilter = $q !== '' || $jenis !== '' || $dari !== '' || $sampai !== '';

$pageTitle = 'Transaksi';
$activeMenu = 'transaksi';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">Buku Kas</div>
        <h1>Transaksi Kas</h1>
        <p>Kelola seluruh penerimaan dan pengeluaran kas <?= e(UMKM_NAME) ?>. Nomor transaksi dibuat otomatis oleh sistem.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('laporan.php')) ?>" class="btn btn-soft"><i class="bi bi-file-earmark-text"></i> Laporan</a>
        <a href="<?= e(url('transaksi_form.php')) ?>" class="btn btn-navy"><i class="bi bi-plus-lg"></i> Tambah Transaksi</a>
    </div>
</div>

<div class="card-app filter-card">
    <div class="filter-head"><i class="bi bi-funnel-fill"></i> Filter &amp; Pencarian</div>
    <form method="get" action="<?= e(url('transaksi.php')) ?>">
        <div class="row g-3">
            <div class="col-lg-4">
                <label class="form-label" for="q">Cari transaksi</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search"></i></span>
                    <input type="text" class="form-control" id="q" name="q" value="<?= e($q) ?>" placeholder="Nomor atau keterangan...">
                </div>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label" for="jenis">Jenis</label>
                <select class="form-select" id="jenis" name="jenis">
                    <option value="">Semua jenis</option>
                    <option value="penerimaan"<?= selected($jenis, 'penerimaan') ?>>Penerimaan</option>
                    <option value="pengeluaran"<?= selected($jenis, 'pengeluaran') ?>>Pengeluaran</option>
                </select>
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label" for="dari">Dari tanggal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>">
            </div>
            <div class="col-lg-2 col-md-4">
                <label class="form-label" for="sampai">Sampai tanggal</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>">
            </div>
            <div class="col-lg-2">
                <div class="filter-actions">
                    <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-funnel"></i> Terapkan</button>
                    <?php if ($hasFilter): ?>
                        <a href="<?= e(url('transaksi.php')) ?>" class="btn btn-outline-soft btn-icon" title="Reset filter"><i class="bi bi-arrow-counterclockwise"></i></a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </form>
</div>

<div class="card-app">
    <div class="card-head">
        <div>
            <h3 class="card-title-app">Daftar Transaksi</h3>
            <p class="card-subtitle">
                <?= number_format($totalRows, 0, ',', '.') ?> transaksi ditemukan
                <?= $hasFilter ? 'sesuai filter' : 'di seluruh periode' ?>.
            </p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="badge-soft green"><i class="bi bi-arrow-down-left"></i> <?= e(rupiah($sums['masuk'])) ?></span>
            <span class="badge-soft red"><i class="bi bi-arrow-up-right"></i> <?= e(rupiah($sums['keluar'])) ?></span>
        </div>
    </div>
    <div class="card-body-app pt-3">
        <?php if (!$transaksi): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-inbox"></i></div>
                <h5><?= $hasFilter ? 'Tidak ada transaksi yang cocok' : 'Belum ada transaksi' ?></h5>
                <p><?= $hasFilter ? 'Coba ubah kata kunci atau rentang tanggal pencarian.' : 'Transaksi penerimaan dan pengeluaran kas akan tampil di sini.' ?></p>
                <?php if ($hasFilter): ?>
                    <a href="<?= e(url('transaksi.php')) ?>" class="btn btn-soft btn-sm"><i class="bi bi-arrow-counterclockwise"></i> Reset Filter</a>
                <?php else: ?>
                    <a href="<?= e(url('transaksi_form.php')) ?>" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg"></i> Tambah Transaksi</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="table-scroll-hint d-md-none"><i class="bi bi-arrows-move"></i> Geser tabel ke samping untuk melihat seluruh kolom.</div>
            <div class="table-responsive-app">
                <table class="table-app table-scroll">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Nomor</th>
                            <th>Keterangan</th>
                            <th>Jenis</th>
                            <th>Nota</th>
                            <th class="text-end">Nominal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transaksi as $trx): ?>
                            <tr>
                                <td style="white-space:nowrap">
                                    <span class="cell-main"><?= e(tanggal_pendek($trx['tanggal'])) ?></span>
                                </td>
                                <td><span class="badge-soft" style="font-family:monospace"><?= e($trx['nomor_transaksi']) ?></span></td>
                                <td style="max-width:300px"><?= e($trx['keterangan']) ?></td>
                                <td><span class="type-badge <?= e(jenis_class($trx['jenis'])) ?>"><i class="bi <?= e(jenis_icon($trx['jenis'])) ?>"></i><?= e(jenis_singkat($trx['jenis'])) ?></span></td>
                                <td>
                                    <?php if ($trx['nota']): ?>
                                        <button type="button" class="nota-pill border-0" data-bs-toggle="modal" data-bs-target="#notaPreviewModal"
                                                data-nota-src="<?= e(nota_url((int) $trx['id'])) ?>"
                                                data-nota-type="<?= e(nota_mime($trx['nota'])) ?>"
                                                data-nota-title="<?= e($trx['nomor_transaksi']) ?>">
                                            <i class="bi bi-paperclip"></i> Lihat
                                        </button>
                                    <?php else: ?>
                                        <span class="nota-pill none"><i class="bi bi-dash"></i></span>
                                    <?php endif; ?>
                                </td>
                                <td class="num <?= $trx['jenis'] === 'penerimaan' ? 'amount-positive' : 'amount-negative' ?>">
                                    <?= $trx['jenis'] === 'penerimaan' ? '+' : '&minus;' ?> <?= e(rupiah($trx['nominal'])) ?>
                                </td>
                                <td>
                                    <div class="actions">
                                        <a href="<?= e(url('transaksi_detail.php?id=' . (int) $trx['id'])) ?>" class="btn btn-outline-soft" data-bs-toggle="tooltip" title="Detail"><i class="bi bi-eye"></i></a>
                                        <a href="<?= e(url('transaksi_form.php?id=' . (int) $trx['id'])) ?>" class="btn btn-outline-soft" data-bs-toggle="tooltip" title="Edit"><i class="bi bi-pencil"></i></a>
                                        <form action="<?= e(url('transaksi_hapus.php')) ?>" method="post" id="hapus-<?= (int) $trx['id'] ?>" class="d-none">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $trx['id'] ?>">
                                        </form>
                                        <button type="button" class="btn btn-outline-soft" data-bs-toggle="tooltip" title="Hapus"
                                                data-confirm="Transaksi <?= e($trx['nomor_transaksi']) ?> akan dihapus permanen beserta notanya. Saldo kas akan dihitung ulang otomatis."
                                                data-confirm-title="Hapus transaksi?"
                                                data-form="hapus-<?= (int) $trx['id'] ?>">
                                            <i class="bi bi-trash3"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3 pt-3 border-top">
                <small class="text-muted-app">
                    Menampilkan <?= number_format($offset + 1, 0, ',', '.') ?>&ndash;<?= number_format(min($offset + $perPage, $totalRows), 0, ',', '.') ?>
                    dari <?= number_format($totalRows, 0, ',', '.') ?> transaksi
                </small>
                <?php if ($totalPages > 1): ?>
                    <nav aria-label="Navigasi halaman transaksi">
                        <ul class="pagination pagination-sm mb-0">
                            <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(page_url(max(1, $page - 1))) ?>" aria-label="Sebelumnya"><i class="bi bi-chevron-left"></i></a>
                            </li>
                            <?php foreach (pagination_range($page, $totalPages) as $p): ?>
                                <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= e(page_url($p)) ?>"><?= $p ?></a>
                                </li>
                            <?php endforeach; ?>
                            <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                                <a class="page-link" href="<?= e(page_url(min($totalPages, $page + 1))) ?>" aria-label="Berikutnya"><i class="bi bi-chevron-right"></i></a>
                            </li>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
