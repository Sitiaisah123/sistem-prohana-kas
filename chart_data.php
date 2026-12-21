<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, max-age=0');

if (!is_logged_in()) {
    http_response_code(401);
    echo json_encode(['error' => 'Silakan masuk terlebih dahulu.']);
    exit;
}

$year = (int) get('tahun', date('Y'));
if ($year < 2000 || $year > 2100) {
    $year = (int) date('Y');
}

$rows = get_statistik_bulanan($year);
$labels = [];
$income = [];
$expense = [];
foreach ($rows as $row) {
    $labels[] = bulan_singkat((int) $row['bulan']);
    $income[] = (float) $row['masuk'];
    $expense[] = (float) $row['keluar'];
}

echo json_encode([
    'year' => $year,
    'labels' => $labels,
    'income' => $income,
    'expense' => $expense,
], JSON_UNESCAPED_UNICODE);
