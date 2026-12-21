<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$profil = get_profil();
$jenis = (string) get('jenis', 'gabungan');
if (!in_array($jenis, ['gabungan', 'penerimaan', 'pengeluaran'], true)) {
    $jenis = 'gabungan';
}

$dari = (string) get('dari', date('Y-m-01'));
$sampai = (string) get('sampai', date('Y-m-d'));
if (!valid_date($dari)) {
    $dari = date('Y-m-01');
}
if (!valid_date($sampai)) {
    $sampai = date('Y-m-d');
}
if ($dari > $sampai) {
    [$dari, $sampai] = [$sampai, $dari];
}

$conditions = ['tanggal >= ?', 'tanggal <= ?'];
$params = [$dari, $sampai];
if ($jenis !== 'gabungan') {
    $conditions[] = 'jenis = ?';
    $params[] = $jenis;
}
$where = ' WHERE ' . implode(' AND ', $conditions);
$stmt = db()->prepare('SELECT * FROM transaksi' . $where . ' ORDER BY tanggal ASC, id ASC');
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totals = get_total_kas($dari, $sampai);

$titleMap = [
    'gabungan' => 'Laporan Penerimaan &amp; Pengeluaran Kas',
    'penerimaan' => 'Laporan Penerimaan Kas',
    'pengeluaran' => 'Laporan Pengeluaran Kas',
];
$reportTitle = $titleMap[$jenis];
$periodLabel = tanggal_pendek($dari) . ' &ndash; ' . tanggal_pendek($sampai);

$tabBase = ['dari' => $dari, 'sampai' => $sampai];
$pdfQuery = http_build_query(['jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]);

$quickLinks = [
    ['label' => 'Bulan Ini', 'dari' => date('Y-m-01'), 'sampai' => date('Y-m-t')],
    ['label' => 'Bulan Lalu', 'dari' => date('Y-m-01', strtotime('first day of last month')), 'sampai' => date('Y-m-t', strtotime('last day of last month'))],
    ['label' => 'Tahun Ini', 'dari' => date('Y-01-01'), 'sampai' => date('Y-12-31')],
];

$pageTitle = 'Laporan';
$activeMenu = 'laporan';
include __DIR__ . '/includes/header.php';
?>

<div class="page-heading">
    <div>
        <div class="eyebrow">Rekapitulasi</div>
        <h1>Laporan Kas</h1>
        <p>Tinjau laporan penerimaan, pengeluaran, atau gabungan kas berdasarkan rentang tanggal tertentu.</p>
    </div>
    <div class="page-actions">
        <a href="<?= e(url('laporan_pdf.php?' . $pdfQuery)) ?>" class="btn btn-navy" target="_blank" rel="noopener">
            <i class="bi bi-file-earmark-pdf"></i> Unduh PDF
        </a>
        <button type="button" class="btn btn-soft" onclick="window.print()"><i class="bi bi-printer"></i> Cetak</button>
    </div>
</div>

<div class="card-app filter-card">
    <div class="d-flex align-items-center justify-content-between gap-3 flex-wrap mb-3">
        <div class="tab-pills">
            <a href="<?= e(url('laporan.php?' . http_build_query(array_merge($tabBase, ['jenis' => 'gabungan'])))) ?>" class="<?= $jenis === 'gabungan' ? 'active' : '' ?>">Gabungan</a>
            <a href="<?= e(url('laporan.php?' . http_build_query(array_merge($tabBase, ['jenis' => 'penerimaan'])))) ?>" class="<?= $jenis === 'penerimaan' ? 'active' : '' ?>">Penerimaan</a>
            <a href="<?= e(url('laporan.php?' . http_build_query(array_merge($tabBase, ['jenis' => 'pengeluaran'])))) ?>" class="<?= $jenis === 'pengeluaran' ? 'active' : '' ?>">Pengeluaran</a>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <?php foreach ($quickLinks as $quick): ?>
                <a href="<?= e(url('laporan.php?' . http_build_query(['jenis' => $jenis, 'dari' => $quick['dari'], 'sampai' => $quick['sampai']]))) ?>" class="btn btn-outline-soft btn-sm"><?= e($quick['label']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>

    <form method="get" action="<?= e(url('laporan.php')) ?>">
        <input type="hidden" name="jenis" value="<?= e($jenis) ?>">
        <div class="row g-3 align-items-end">
            <div class="col-md-4 col-lg-3">
                <label class="form-label" for="dari">Tanggal awal</label>
                <input type="date" class="form-control" id="dari" name="dari" value="<?= e($dari) ?>" required>
            </div>
            <div class="col-md-4 col-lg-3">
                <label class="form-label" for="sampai">Tanggal akhir</label>
                <input type="date" class="form-control" id="sampai" name="sampai" value="<?= e($sampai) ?>" required>
            </div>
            <div class="col-md-4 col-lg-3">
                <button type="submit" class="btn btn-navy w-100"><i class="bi bi-funnel"></i> Tampilkan Laporan</button>
            </div>
            <div class="col-lg-3 text-md-end">
                <span class="badge-soft gold"><i class="bi bi-calendar-range"></i> <?= number_format(count($rows), 0, ',', '.') ?> transaksi</span>
            </div>
        </div>
    </form>
</div>

<div class="card-app">
    <div class="card-body-app">
        <div class="report-sheet p-0">
            <div class="report-letterhead">
                <div class="report-brand">
                    <img src="<?= e(logo_url($profil)) ?>" alt="Logo <?= e($profil['nama_usaha'] ?? UMKM_NAME) ?>">
                    <div>
                        <h3><?= e($profil['nama_usaha'] ?? UMKM_NAME) ?></h3>
                        <p><?= e($profil['alamat'] ?? '-') ?></p>
                        <p>
                            <?php if (!empty($profil['telepon']) && $profil['telepon'] !== '-'): ?><i class="bi bi-telephone"></i> <?= e($profil['telepon']) ?><?php endif; ?>
                            <?php if (!empty($profil['email']) && $profil['email'] !== '-'): ?> &nbsp; <i class="bi bi-envelope"></i> <?= e($profil['email']) ?><?php endif; ?>
                        </p>
                    </div>
                </div>
                <div class="report-title">
                    <strong><?= $reportTitle ?></strong>
                    <span>Periode <?= $periodLabel ?></span>
                </div>
            </div>

            <div class="report-summary">
                <div class="rs-box">
                    <small>Total Penerimaan</small>
                    <strong class="amount-positive"><?= e(rupiah($totals['penerimaan'])) ?></strong>
                </div>
                <div class="rs-box">
                    <small>Total Pengeluaran</small>
                    <strong class="amount-negative"><?= e(rupiah($totals['pengeluaran'])) ?></strong>
                </div>
                <div class="rs-box">
                    <small>Saldo Periode</small>
                    <strong class="<?= $totals['saldo'] >= 0 ? 'text-navy' : 'amount-negative' ?>"><?= e(rupiah($totals['saldo'])) ?></strong>
                </div>
            </div>

            <?php if (!$rows): ?>
                <div class="empty-state">
                    <div class="empty-icon"><i class="bi bi-file-earmark-bar-graph"></i></div>
                    <h5>Tidak ada transaksi pada periode ini</h5>
                    <p>Ubah rentang tanggal atau pilih jenis laporan lain.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive-app">
                    <table class="table-app report-table">
                        <thead>
                            <tr>
                                <th style="width:46px">No</th>
                                <th>Tanggal</th>
                                <th>Nomor</th>
                                <th>Keterangan</th>
                                <th>Nota</th>
                                <?php if ($jenis === 'gabungan'): ?>
                                    <th class="text-end">Penerimaan</th>
                                    <th class="text-end">Pengeluaran</th>
                                <?php else: ?>
                                    <th class="text-end">Nominal</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($rows as $trx): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td style="white-space:nowrap"><?= e(tanggal_pendek($trx['tanggal'])) ?></td>
                                    <td><span style="font-family:monospace;font-size:10.5px"><?= e($trx['nomor_transaksi']) ?></span></td>
                                    <td><?= e($trx['keterangan']) ?></td>
                                    <td>
                                        <?php if ($trx['nota']): ?>
                                            <div class="d-flex gap-1">
                                                <button type="button" class="nota-pill border-0" data-bs-toggle="modal" data-bs-target="#notaPreviewModal"
                                                        data-nota-src="<?= e(nota_url((int) $trx['id'])) ?>"
                                                        data-nota-type="<?= e(nota_mime($trx['nota'])) ?>"
                                                        data-nota-title="<?= e($trx['nomor_transaksi']) ?>">
                                                    <i class="bi bi-eye"></i>
                                                </button>
                                                <a href="<?= e(nota_url((int) $trx['id'], true)) ?>" class="nota-pill" title="Unduh nota">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                            </div>
                                        <?php else: ?>
                                            <span class="nota-pill none"><i class="bi bi-dash"></i></span>
                                        <?php endif; ?>
                                    </td>
                                    <?php if ($jenis === 'gabungan'): ?>
                                        <td class="num amount-positive"><?= $trx['jenis'] === 'penerimaan' ? e(rupiah($trx['nominal'])) : '-' ?></td>
                                        <td class="num amount-negative"><?= $trx['jenis'] === 'pengeluaran' ? e(rupiah($trx['nominal'])) : '-' ?></td>
                                    <?php else: ?>
                                        <td class="num <?= $trx['jenis'] === 'penerimaan' ? 'amount-positive' : 'amount-negative' ?>"><?= e(rupiah($trx['nominal'])) ?></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="report-total-row">
                                <td colspan="5" class="text-end">Total</td>
                                <?php if ($jenis === 'gabungan'): ?>
                                    <td class="num amount-positive"><?= e(rupiah($totals['penerimaan'])) ?></td>
                                    <td class="num amount-negative"><?= e(rupiah($totals['pengeluaran'])) ?></td>
                                <?php else: ?>
                                    <td class="num <?= $jenis === 'penerimaan' ? 'amount-positive' : 'amount-negative' ?>">
                                        <?= e(rupiah($jenis === 'penerimaan' ? $totals['penerimaan'] : $totals['pengeluaran'])) ?>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>

            <div class="report-foot">
                <span>Laporan ini dihasilkan otomatis oleh <?= e(APP_NAME) ?> &middot; <?= e(UMKM_NAME) ?>.</span>
                <span>Dicetak <?= e(tanggal_id(date('Y-m-d'), true)) ?> pukul <?= e(date('H:i')) ?> WIB</span>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
