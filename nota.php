<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_login();

$id = (int) get('id', 0);
$trx = $id > 0 ? get_transaksi($id) : null;
if (!$trx || !$trx['nota']) {
    http_response_code(404);
    exit('Nota tidak ditemukan.');
}

$path = upload_file_path('nota', (string) $trx['nota']);
if ($path === null) {
    http_response_code(404);
    exit('File nota tidak ditemukan.');
}

$download = (string) get('download', '') === '1';
$mime = nota_mime((string) $trx['nota']);
$extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
$filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $trx['nomor_transaksi']) . '.' . $extension;

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($path));
header('Content-Disposition: ' . ($download ? 'attachment' : 'inline') . '; filename="' . $filename . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header('Pragma: public');

readfile($path);
exit;
