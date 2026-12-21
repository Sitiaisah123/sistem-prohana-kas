<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$profil = get_profil();
$user = current_user();
$totals = get_total_kas();

$monthStart = date('Y-m-01');
$monthEnd = date('Y-m-t');
$monthTotals = get_total_kas($monthStart, $monthEnd);
$prevStart = date('Y-m-01', strtotime('first day of last month'));
$prevEnd = date('Y-m-t', strtotime('last day of last month'));
$prevTotals = get_total_kas($prevStart, $prevEnd);

$trendIncome = percent_change($monthTotals['penerimaan'], $prevTotals['penerimaan']);
$trendExpense = percent_change($monthTotals['pengeluaran'], $prevTotals['pengeluaran']);

$years = get_tahun_tersedia();
$selectedYear = (int) get('tahun', date('Y'));
if (!in_array($selectedYear, $years, true)) {
    $selectedYear = (int) date('Y');
}
$chartRows = get_statistik_bulanan($selectedYear);
$chartLabels = array_map(static fn ($row): string => bulan_singkat((int) $row['bulan']), $chartRows);
$chartIncome = array_map(static fn ($row): float => (float) $row['masuk'], $chartRows);
$chartExpense = array_map(static fn ($row): float => (float) $row['keluar'], $chartRows);

$recent = get_recent_transaksi(7);
$totalArus = $totals['penerimaan'] + $totals['pengeluaran'];
$incomeShare = $totalArus > 0 ? (int) round(($totals['penerimaan'] / $totalArus) * 100) : 0;

$pageTitle = 'Dashboard';
$activeMenu = 'dashboard';
$useChart = true;
include __DIR__ . '/includes/header.php';
?>

<div class="hero-strip">
    <div>
        <div class="eyebrow" style="color:#d8bb7c;margin-bottom:6px"><?= e(tanggal_id(date('Y-m-d'), true)) ?></div>
        <h1><?= e(greeting()) ?>, <?= e($user['nama'] ?? 'Administrator') ?>.</h1>
        <p>Berikut ringkasan arus kas <?= e(UMKM_NAME) ?> hari ini. Semua perubahan transaksi langsung memperbarui saldo dan grafik.</p>
    </div>
    <div class="hero-actions">
        <a href="<?= e(url('transaksi_form.php')) ?>" class="btn btn-gold">
            <i class="bi bi-plus-lg"></i> Catat Transaksi
        </a>
        <a href="<?= e(url('laporan.php')) ?>" class="btn btn-glass">
            <i class="bi bi-file-earmark-text"></i> Lihat Laporan
        </a>
    </div>
</div>

<div class="stat-grid">
    <div class="stat-card stat-income">
        <div class="stat-top">
            <div>
                <div class="stat-label">Total Penerimaan Kas</div>
                <div class="stat-value"><?= e(rupiah($totals['penerimaan'])) ?></div>
            </div>
            <div class="stat-icon"><i class="bi bi-arrow-down-left"></i></div>
        </div>
        <div class="stat-foot">
            <?php if ($trendIncome !== null): ?>
                <span class="trend <?= $trendIncome >= 0 ? 'up' : 'down' ?>">
                    <i class="bi bi-arrow-<?= $trendIncome >= 0 ? 'up' : 'down' ?>-right"></i>
                    <?= e(number_format(abs($trendIncome), 1, ',', '.')) ?>%
                </span>
            <?php else: ?>
                <span class="trend up"><i class="bi bi-stars"></i> Bulan ini</span>
            <?php endif; ?>
            <span>dibanding bulan lalu</span>
        </div>
    </div>

    <div class="stat-card stat-expense">
        <div class="stat-top">
            <div>
                <div class="stat-label">Total Pengeluaran Kas</div>
                <div class="stat-value"><?= e(rupiah($totals['pengeluaran'])) ?></div>
            </div>
            <div class="stat-icon"><i class="bi bi-arrow-up-right"></i></div>
        </div>
        <div class="stat-foot">
            <?php if ($trendExpense !== null): ?>
                <span class="trend <?= $trendExpense <= 0 ? 'up' : 'down' ?>">
                    <i class="bi bi-arrow-<?= $trendExpense >= 0 ? 'up' : 'down' ?>-right"></i>
                    <?= e(number_format(abs($trendExpense), 1, ',', '.')) ?>%
                </span>
            <?php else: ?>
                <span class="trend up"><i class="bi bi-stars"></i> Bulan ini</span>
            <?php endif; ?>
            <span>dibanding bulan lalu</span>
        </div>
    </div>

    <div class="stat-card stat-balance">
        <div class="stat-top">
            <div>
                <div class="stat-label">Saldo Kas Tersedia</div>
                <div class="stat-value"><?= e(rupiah($totals['saldo'])) ?></div>
            </div>
            <div class="stat-icon"><i class="bi bi-wallet2"></i></div>
        </div>
        <div class="stat-foot">
            <span class="badge-soft gold"><i class="bi bi-journal-check"></i> <?= number_format($totals['jumlah'], 0, ',', '.') ?> transaksi</span>
            <span>saldo berjalan otomatis</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="card-app h-100">
            <div class="card-head">
                <div>
                    <h3 class="card-title-app">Perbandingan Arus Kas</h3>
                    <p class="card-subtitle">Penerimaan dan pengeluaran kas setiap bulan tahun <?= e((string) $selectedYear) ?>.</p>
                </div>
                <select class="form-select year-select" id="yearFilter" aria-label="Filter tahun grafik">
                    <?php foreach ($years as $year): ?>
                        <option value="<?= e((string) $year) ?>"<?= selected($selectedYear, $year) ?>><?= e((string) $year) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="card-body-app">
                <div class="chart-legend mb-2">
                    <span><span class="legend-dot green"></span>Penerimaan</span>
                    <span><span class="legend-dot red"></span>Pengeluaran</span>
                </div>
                <div class="chart-wrap">
                    <canvas id="cashChart" aria-label="Grafik penerimaan dan pengeluaran kas" role="img"></canvas>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card-app h-100">
            <div class="card-head">
                <div>
                    <h3 class="card-title-app">Komposisi Kas</h3>
                    <p class="card-subtitle">Perbandingan total arus kas masuk dan keluar.</p>
                </div>
            </div>
            <div class="card-body-app">
                <div class="chart-wrap-sm" style="height:230px">
                    <canvas id="compositionChart" aria-label="Komposisi penerimaan dan pengeluaran kas" role="img"></canvas>
                    <div class="donut-center">
                        <small><?= $totalArus > 0 ? 'Penerimaan' : 'Kas' ?></small>
                        <strong><?= $totalArus > 0 ? e((string) $incomeShare) . '%' : '&mdash;' ?></strong>
                    </div>
                </div>
                <div class="divider"></div>
                <div class="quick-stat">
                    <div class="qs-label"><span class="qs-icon" style="background:var(--navy-soft);color:var(--navy-600)"><i class="bi bi-calendar3"></i></span> Bulan ini</div>
                    <strong><?= number_format($monthTotals['jumlah'], 0, ',', '.') ?> transaksi</strong>
                </div>
                <div class="quick-stat">
                    <div class="qs-label"><span class="qs-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-arrow-down-left"></i></span> Masuk bulan ini</div>
                    <strong class="amount-positive"><?= e(rupiah($monthTotals['penerimaan'])) ?></strong>
                </div>
                <div class="quick-stat">
                    <div class="qs-label"><span class="qs-icon" style="background:var(--danger-soft);color:var(--danger)"><i class="bi bi-arrow-up-right"></i></span> Keluar bulan ini</div>
                    <strong class="amount-negative"><?= e(rupiah($monthTotals['pengeluaran'])) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card-app mt-4">
    <div class="card-head">
        <div>
            <h3 class="card-title-app">Transaksi Terbaru</h3>
            <p class="card-subtitle">Ringkasan tujuh transaksi terakhir yang tercatat di sistem.</p>
        </div>
        <a href="<?= e(url('transaksi.php')) ?>" class="btn btn-soft btn-sm">Lihat Semua <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="card-body-app pt-3">
        <?php if (!$recent): ?>
            <div class="empty-state">
                <div class="empty-icon"><i class="bi bi-receipt"></i></div>
                <h5>Belum ada transaksi</h5>
                <p>Mulai catat penerimaan atau pengeluaran kas pertama Anda.</p>
                <a href="<?= e(url('transaksi_form.php')) ?>" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg"></i> Tambah Transaksi</a>
            </div>
        <?php else: ?>
            <div class="table-responsive-app">
                <table class="table-app">
                    <thead>
                        <tr>
                            <th>Transaksi</th>
                            <th>Tanggal</th>
                            <th class="d-none d-sm-table-cell">Jenis</th>
                            <th class="d-none d-md-table-cell">Nota</th>
                            <th class="text-end">Nominal</th>
                            <th class="d-none d-sm-table-cell"></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $trx): ?>
                            <tr>
                                <td>
                                    <span class="cell-main"><?= e($trx['keterangan']) ?></span>
                                    <span class="cell-sub"><?= e($trx['nomor_transaksi']) ?></span>
                                </td>
                                <td><?= e(tanggal_pendek($trx['tanggal'])) ?></td>
                                <td class="d-none d-sm-table-cell"><span class="type-badge <?= e(jenis_class($trx['jenis'])) ?>"><i class="bi <?= e(jenis_icon($trx['jenis'])) ?>"></i><?= e(jenis_singkat($trx['jenis'])) ?></span></td>
                                <td class="d-none d-md-table-cell">
                                    <?php if ($trx['nota']): ?>
                                        <button type="button" class="nota-pill border-0" data-bs-toggle="modal" data-bs-target="#notaPreviewModal"
                                                data-nota-src="<?= e(nota_url((int) $trx['id'])) ?>"
                                                data-nota-type="<?= e(nota_mime($trx['nota'])) ?>"
                                                data-nota-title="<?= e($trx['nomor_transaksi']) ?>">
                                            <i class="bi bi-paperclip"></i> Ada
                                        </button>
                                    <?php else: ?>
                                        <span class="nota-pill none"><i class="bi bi-dash"></i> -</span>
                                    <?php endif; ?>
                                </td>
                                <td class="num <?= $trx['jenis'] === 'penerimaan' ? 'amount-positive' : 'amount-negative' ?>">
                                    <?= $trx['jenis'] === 'penerimaan' ? '+' : '&minus;' ?> <?= e(rupiah($trx['nominal'])) ?>
                                </td>
                                <td class="d-none d-sm-table-cell">
                                    <div class="actions">
                                        <a href="<?= e(url('transaksi_detail.php?id=' . (int) $trx['id'])) ?>" class="btn btn-outline-soft" data-bs-toggle="tooltip" title="Detail">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
$chartJson = json_encode([
    'labels' => $chartLabels,
    'income' => $chartIncome,
    'expense' => $chartExpense,
], JSON_UNESCAPED_UNICODE);
$chartDataUrl = url('chart_data.php');
$totalIncomeValue = (float) $totals['penerimaan'];
$totalExpenseValue = (float) $totals['pengeluaran'];

$inlineScript = <<<HTML
<script>
(function () {
    const initial = {$chartJson};
    const currency = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
    const cashEl = document.getElementById('cashChart');
    let cashChart = null;

    function compact(value) {
        if (value >= 1000000000) return (value / 1000000000).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' M';
        if (value >= 1000000) return (value / 1000000).toLocaleString('id-ID', {maximumFractionDigits: 1}) + ' jt';
        if (value >= 1000) return (value / 1000).toLocaleString('id-ID', {maximumFractionDigits: 0}) + ' rb';
        return value;
    }

    function drawCash(data) {
        if (!cashEl || !window.Chart) return;
        const ctx = cashEl.getContext('2d');
        const incomeFill = ctx.createLinearGradient(0, 0, 0, 330);
        incomeFill.addColorStop(0, 'rgba(14, 159, 110, .95)');
        incomeFill.addColorStop(1, 'rgba(14, 159, 110, .55)');
        const expenseFill = ctx.createLinearGradient(0, 0, 0, 330);
        expenseFill.addColorStop(0, 'rgba(224, 60, 82, .92)');
        expenseFill.addColorStop(1, 'rgba(224, 60, 82, .48)');

        if (cashChart) {
            cashChart.data.labels = data.labels;
            cashChart.data.datasets[0].data = data.income;
            cashChart.data.datasets[1].data = data.expense;
            cashChart.update();
            return;
        }

        cashChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: data.labels,
                datasets: [
                    {
                        label: 'Penerimaan',
                        data: data.income,
                        backgroundColor: incomeFill,
                        borderRadius: 7,
                        borderSkipped: false,
                        maxBarThickness: 26
                    },
                    {
                        label: 'Pengeluaran',
                        data: data.expense,
                        backgroundColor: expenseFill,
                        borderRadius: 7,
                        borderSkipped: false,
                        maxBarThickness: 26
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (item) {
                                return ' ' + item.dataset.label + ': ' + currency.format(item.parsed.y);
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, border: { display: false } },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: 'rgba(125, 138, 160, .12)' },
                        ticks: { callback: function (value) { return compact(value); } }
                    }
                }
            }
        });
    }

    drawCash(initial);

    const yearFilter = document.getElementById('yearFilter');
    if (yearFilter) {
        yearFilter.addEventListener('change', function () {
            fetch('{$chartDataUrl}?tahun=' + encodeURIComponent(yearFilter.value), {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
                .then(function (res) { return res.json(); })
                .then(function (data) { if (data && data.labels) drawCash(data); })
                .catch(function () {});
        });
    }

    const compEl = document.getElementById('compositionChart');
    if (compEl && window.Chart) {
        new Chart(compEl, {
            type: 'doughnut',
            data: {
                labels: ['Penerimaan', 'Pengeluaran'],
                datasets: [{
                    data: [{$totalIncomeValue}, {$totalExpenseValue}],
                    backgroundColor: ['#0e9f6e', '#e03c52'],
                    hoverBackgroundColor: ['#0b8a5f', '#c93247'],
                    borderWidth: 4,
                    borderColor: '#fff',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 16 } },
                    tooltip: {
                        callbacks: {
                            label: function (item) { return ' ' + item.label + ': ' + currency.format(item.parsed); }
                        }
                    }
                }
            }
        });
    }

})();
</script>
HTML;

include __DIR__ . '/includes/footer.php';
