<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('profil.php');
}
verify_csrf('profil.php');

$id = (int) post('id', 0);
$stmt = db()->prepare('SELECT * FROM foto_produk WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$foto = $stmt->fetch();

if (!$foto) {
    flash('danger', 'Foto produk tidak ditemukan.');
    redirect('profil_edit.php#foto');
}

try {
    $delete = db()->prepare('DELETE FROM foto_produk WHERE id = ?');
    $delete->execute([$id]);
    delete_upload('profil', $foto['file']);
    flash('success', 'Foto produk berhasil dihapus dari galeri.');
} catch (Throwable $e) {
    error_log('Hapus foto: ' . $e->getMessage());
    flash('danger', 'Foto produk gagal dihapus.');
}

redirect('profil_edit.php#foto');
