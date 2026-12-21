<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('transaksi.php');
}
verify_csrf('transaksi.php');

$id = (int) post('id', 0);
$trx = $id > 0 ? get_transaksi($id) : null;
if (!$trx) {
    flash('danger', 'Transaksi tidak ditemukan atau sudah dihapus.');
    redirect('transaksi.php');
}

try {
    $stmt = db()->prepare('DELETE FROM transaksi WHERE id = ?');
    $stmt->execute([$id]);
    if ($trx['nota']) {
        delete_upload('nota', $trx['nota']);
    }
    flash('success', 'Transaksi <strong>' . e($trx['nomor_transaksi']) . '</strong> berhasil dihapus. Saldo kas telah diperbarui.');
} catch (Throwable $e) {
    error_log('Hapus transaksi: ' . $e->getMessage());
    flash('danger', 'Transaksi gagal dihapus. Silakan coba lagi.');
}

redirect('transaksi.php');
