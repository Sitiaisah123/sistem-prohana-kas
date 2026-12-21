<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$autoload = BASE_PATH . '/vendor/autoload.php';
if (!is_file($autoload)) {
    flash('danger', 'Library Dompdf belum tersedia. Jalankan <strong>composer install</strong> pada folder project.');
    redirect('laporan.php');
}
require_once $autoload;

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
$stmt = db()->prepare('SELECT * FROM transaksi WHERE ' . implode(' AND ', $conditions) . ' ORDER BY tanggal ASC, id ASC');
$stmt->execute($params);
$rows = $stmt->fetchAll();

$totals = get_total_kas($dari, $sampai);
$user = current_user();

$titleMap = [
    'gabungan' => 'Laporan Penerimaan &amp; Pengeluaran Kas',
    'penerimaan' => 'Laporan Penerimaan Kas',
    'pengeluaran' => 'Laporan Pengeluaran Kas',
];
$reportTitle = $titleMap[$jenis];
$logo = image_data_uri($profil['logo'] ?? null);

$rowsHtml = '';
if (!$rows) {
    $colspan = $jenis === 'gabungan' ? 7 : 6;
    $rowsHtml = '<tr><td colspan="' . $colspan . '" style="text-align:center;padding:24px;color:#7d8aa0;">Tidak ada transaksi pada periode ini.</td></tr>';
} else {
    $no = 1;
    foreach ($rows as $trx) {
        $noteCell = '-';
        if ($trx['nota']) {
            $noteUrl = absolute_url('nota.php?id=' . (int) $trx['id']);
            $noteCell = '<a href="' . e($noteUrl) . '" style="color:#1b3761;text-decoration:underline;">Lihat</a>';
        }
        $rowsHtml .= '<tr>';
        $rowsHtml .= '<td style="text-align:center">' . $no++ . '</td>';
        $rowsHtml .= '<td>' . e(tanggal_pendek($trx['tanggal'])) . '</td>';
        $rowsHtml .= '<td style="font-size:8px">' . e($trx['nomor_transaksi']) . '</td>';
        $rowsHtml .= '<td>' . e($trx['keterangan']) . '</td>';
        $rowsHtml .= '<td style="text-align:center">' . $noteCell . '</td>';
        if ($jenis === 'gabungan') {
            $rowsHtml .= '<td style="text-align:right;color:#087a55">' . ($trx['jenis'] === 'penerimaan' ? e(rupiah($trx['nominal'])) : '-') . '</td>';
            $rowsHtml .= '<td style="text-align:right;color:#a8273c">' . ($trx['jenis'] === 'pengeluaran' ? e(rupiah($trx['nominal'])) : '-') . '</td>';
        } else {
            $color = $jenis === 'penerimaan' ? '#087a55' : '#a8273c';
            $rowsHtml .= '<td style="text-align:right;color:' . $color . '">' . e(rupiah($trx['nominal'])) . '</td>';
        }
        $rowsHtml .= '</tr>';
    }
}

$totalRow = '';
if ($jenis === 'gabungan') {
    $totalRow = '<tr style="background:#eef2f8;font-weight:bold;">'
        . '<td colspan="5" style="text-align:right;padding:9px;">Total</td>'
        . '<td style="text-align:right;color:#087a55;">' . e(rupiah($totals['penerimaan'])) . '</td>'
        . '<td style="text-align:right;color:#a8273c;">' . e(rupiah($totals['pengeluaran'])) . '</td>'
        . '</tr>';
} else {
    $nominalTotal = $jenis === 'penerimaan' ? $totals['penerimaan'] : $totals['pengeluaran'];
    $color = $jenis === 'penerimaan' ? '#087a55' : '#a8273c';
    $totalRow = '<tr style="background:#eef2f8;font-weight:bold;">'
        . '<td colspan="5" style="text-align:right;padding:9px;">Total</td>'
        . '<td style="text-align:right;color:' . $color . ';">' . e(rupiah($nominalTotal)) . '</td>'
        . '</tr>';
}

$alamat = trim((string) ($profil['alamat'] ?? '-'));
$telepon = trim((string) ($profil['telepon'] ?? '-'));
$email = trim((string) ($profil['email'] ?? '-'));
$kontak = [];
if ($telepon !== '' && $telepon !== '-') {
    $kontak[] = 'Telp. ' . $telepon;
}
if ($email !== '' && $email !== '-') {
    $kontak[] = $email;
}
$logoHtml = $logo
    ? '<img src="' . $logo . '" style="width:64px;height:64px;object-fit:contain;" alt="Logo">'
    : '<div style="width:64px;height:64px;border:2px solid #c9a35d;border-radius:50%;text-align:center;line-height:60px;font-size:22px;font-weight:bold;color:#0c1b33;">SP</div>';

ob_start();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?= strip_tags($reportTitle) ?> <?= e(UMKM_NAME) ?></title>
    <style>
        @page { margin: 26px 30px 34px 30px; }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 9.5px;
            color: #1c2739;
            line-height: 1.45;
        }
        .letterhead { width: 100%; border-bottom: 2.5px solid #0c1b33; padding-bottom: 12px; margin-bottom: 16px; }
        .letterhead td { vertical-align: middle; }
        .brand-name { font-size: 17px; font-weight: bold; color: #0c1b33; letter-spacing: -.3px; }
        .brand-sub { font-size: 8.5px; color: #5f6d82; margin-top: 2px; }
        .report-title { text-align: right; }
        .report-title .title { font-size: 12px; font-weight: bold; color: #0c1b33; text-transform: uppercase; letter-spacing: .5px; }
        .report-title .period { font-size: 8.5px; color: #5f6d82; margin-top: 3px; }
        .summary { width: 100%; border-collapse: separate; border-spacing: 8px; margin: 0 -8px 14px -8px; }
        .summary td { width: 33.33%; padding: 9px 12px; background: #f6f8fc; border: 1px solid #e3e9f2; border-radius: 6px; }
        .summary .label { font-size: 7.5px; text-transform: uppercase; letter-spacing: .6px; color: #69778c; font-weight: bold; }
        .summary .value { font-size: 12px; font-weight: bold; color: #0c1b33; margin-top: 3px; }
        .summary .green { color: #087a55; }
        .summary .red { color: #a8273c; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data thead th {
            background: #0c1b33;
            color: #ffffff;
            font-size: 7.8px;
            text-transform: uppercase;
            letter-spacing: .5px;
            padding: 8px 7px;
            text-align: left;
            border: 1px solid #0c1b33;
        }
        table.data tbody td { padding: 6.5px 7px; border: 1px solid #e1e7f0; vertical-align: top; }
        table.data tbody tr:nth-child(even) td { background: #f9fbfe; }
        table.data tfoot td { border: 1px solid #d9e1ec; font-size: 9px; }
        .note { margin-top: 14px; padding: 9px 12px; background: #f7f9fc; border-left: 3px solid #c9a35d; color: #5f6d82; font-size: 8px; line-height: 1.6; }
        .signature { width: 100%; margin-top: 30px; }
        .signature td { width: 50%; vertical-align: top; }
        .sig-box { width: 190px; text-align: center; }
        .sig-space { height: 54px; }
        .sig-name { border-top: 1px solid #627087; padding-top: 5px; font-weight: bold; font-size: 9px; }
        .sig-role { font-size: 8px; color: #6b7890; margin-top: 2px; }
        .foot { position: fixed; bottom: -18px; left: 0; right: 0; font-size: 7.2px; color: #8a97aa; border-top: 1px solid #e4eaf3; padding-top: 5px; }
        .foot .right { float: right; }
        .muted { color: #6b7890; }
    </style>
</head>
<body>

<table class="letterhead">
    <tr>
        <td style="width:78px;"><?= $logoHtml ?></td>
        <td>
            <div class="brand-name"><?= e($profil['nama_usaha'] ?? UMKM_NAME) ?></div>
            <div class="brand-sub"><?= e($alamat) ?></div>
            <?php if ($kontak): ?><div class="brand-sub"><?= e(implode('  |  ', $kontak)) ?></div><?php endif; ?>
            <div class="brand-sub">Sistem Informasi Akuntansi Penerimaan &amp; Pengeluaran Kas</div>
        </td>
        <td class="report-title">
            <div class="title"><?= $reportTitle ?></div>
            <div class="period">Periode <?= tanggal_pendek($dari) ?> &ndash; <?= tanggal_pendek($sampai) ?></div>
            <div class="period">Dicetak: <?= tanggal_id(date('Y-m-d')) ?> <?= date('H:i') ?> WIB</div>
        </td>
    </tr>
</table>

<table class="summary">
    <tr>
        <td>
            <div class="label">Total Penerimaan Kas</div>
            <div class="value green"><?= e(rupiah($totals['penerimaan'])) ?></div>
        </td>
        <td>
            <div class="label">Total Pengeluaran Kas</div>
            <div class="value red"><?= e(rupiah($totals['pengeluaran'])) ?></div>
        </td>
        <td>
            <div class="label">Saldo Kas Periode</div>
            <div class="value"><?= e(rupiah($totals['saldo'])) ?></div>
        </td>
    </tr>
</table>

<table class="data">
    <thead>
        <tr>
            <th style="width:5%">No</th>
            <th style="width:11%">Tanggal</th>
            <th style="width:16%">Nomor</th>
            <th>Keterangan</th>
            <th style="width:7%;text-align:center">Nota</th>
            <?php if ($jenis === 'gabungan'): ?>
                <th style="width:14%;text-align:right">Penerimaan</th>
                <th style="width:14%;text-align:right">Pengeluaran</th>
            <?php else: ?>
                <th style="width:16%;text-align:right">Nominal</th>
            <?php endif; ?>
        </tr>
    </thead>
    <tbody>
        <?= $rowsHtml ?>
    </tbody>
    <tfoot>
        <?= $totalRow ?>
    </tfoot>
</table>

<div class="note">
    <strong>Catatan:</strong> Laporan ini disusun berdasarkan data transaksi yang tercatat pada sistem
    <?= e(APP_NAME) ?> <?= e(UMKM_NAME) ?>. Saldo merupakan selisih antara total penerimaan dan total pengeluaran
    pada periode yang dipilih. Tautan nota pada kolom Nota dapat dibuka atau diunduh melalui aplikasi.
</div>

<table class="signature">
    <tr>
        <td>
            <div class="sig-box">
                <div class="muted" style="font-size:8px">Dibuat oleh,</div>
                <div class="sig-space"></div>
                <div class="sig-name"><?= e($user['nama'] ?? 'Administrator') ?></div>
                <div class="sig-role">Administrator <?= e(APP_NAME) ?></div>
            </div>
        </td>
        <td style="text-align:right">
            <div class="sig-box" style="margin-left:auto">
                <div class="muted" style="font-size:8px"><?= e($profil['nama_usaha'] ?? UMKM_NAME) ?>,</div>
                <div class="sig-space"></div>
                <div class="sig-name">Pemilik Usaha</div>
                <div class="sig-role">Mengetahui</div>
            </div>
        </td>
    </tr>
</table>

<div class="foot">
    <?= e(UMKM_NAME) ?> &middot; <?= e(APP_LONG_NAME) ?>
    <span class="right">Dokumen dihasilkan otomatis oleh <?= e(APP_NAME) ?></span>
</div>

</body>
</html>
<?php
$html = (string) ob_get_clean();

$options = new \Dompdf\Options();
$options->set('isRemoteEnabled', false);
$options->set('isPhpEnabled', false);
$options->set('defaultFont', 'DejaVu Sans');
$options->set('chroot', BASE_PATH);

$dompdf = new \Dompdf\Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');

try {
    $dompdf->render();
    $filename = 'Laporan-Kas-Prohana-' . date('Ymd', strtotime($dari)) . '-' . date('Ymd', strtotime($sampai)) . '.pdf';
    $dompdf->stream($filename, ['Attachment' => true]);
    exit;
} catch (Throwable $e) {
    error_log('PDF laporan: ' . $e->getMessage());
    flash('danger', 'Laporan PDF gagal dibuat. Silakan coba lagi.');
    redirect('laporan.php?' . http_build_query(['jenis' => $jenis, 'dari' => $dari, 'sampai' => $sampai]));
}
