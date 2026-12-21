<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';

$installed = false;
$dbError = '';
$error = '';
$success = false;

try {
    $server = db_server();
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', DB_NAME) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $checkPdo = new PDO(
        sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    try {
        $installed = (int) $checkPdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0;
    } catch (PDOException $tableError) {
        if (!str_contains($tableError->getMessage(), '42S02') && !str_contains($tableError->getMessage(), '1146')) {
            throw $tableError;
        }
        $installed = false;
    }
} catch (Throwable $e) {
    $dbError = APP_DEBUG ? $e->getMessage() : 'Koneksi ke MySQL gagal. Pastikan layanan MySQL XAMPP sudah berjalan dan konfigurasi database benar.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
    verify_csrf('install.php');

    $namaAdmin = trim((string) post('nama_admin', 'Administrator'));
    $username = trim((string) post('username'));
    $password = (string) post('password');
    $confirm = (string) post('password_confirm');
    $includeSample = (bool) post('sample_data', false);

    if ($dbError !== '') {
        $error = $dbError;
    } elseif ($namaAdmin === '' || mb_strlen($namaAdmin) > 100) {
        $error = 'Nama administrator wajib diisi (maksimal 100 karakter).';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $error = 'Username 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda minus.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $error = 'Konfirmasi password tidak sama.';
    }

    if ($error === '') {
        try {
            $pdo = new PDO(
                sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME),
                DB_USER,
                DB_PASS,
                [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
            );
            $pdo->exec('SET NAMES utf8mb4');

            $schema = [
                "CREATE TABLE IF NOT EXISTS users (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    nama VARCHAR(100) NOT NULL,
                    username VARCHAR(50) NOT NULL,
                    password VARCHAR(255) NOT NULL,
                    role ENUM('admin') NOT NULL DEFAULT 'admin',
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_users_username (username)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS transaksi (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    nomor_transaksi VARCHAR(30) NOT NULL,
                    tanggal DATE NOT NULL,
                    jenis ENUM('penerimaan','pengeluaran') NOT NULL,
                    keterangan VARCHAR(255) NOT NULL,
                    nominal DECIMAL(15,2) NOT NULL,
                    nota VARCHAR(255) DEFAULT NULL,
                    user_id INT UNSIGNED DEFAULT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id),
                    UNIQUE KEY uq_transaksi_nomor (nomor_transaksi),
                    KEY idx_transaksi_tanggal (tanggal),
                    KEY idx_transaksi_jenis (jenis),
                    CONSTRAINT fk_transaksi_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS profil_usaha (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    nama_usaha VARCHAR(150) NOT NULL,
                    deskripsi TEXT DEFAULT NULL,
                    alamat VARCHAR(255) DEFAULT NULL,
                    telepon VARCHAR(30) DEFAULT NULL,
                    email VARCHAR(100) DEFAULT NULL,
                    instagram VARCHAR(100) DEFAULT NULL,
                    logo VARCHAR(255) DEFAULT NULL,
                    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
                "CREATE TABLE IF NOT EXISTS foto_produk (
                    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    file VARCHAR(255) NOT NULL,
                    caption VARCHAR(150) DEFAULT NULL,
                    urutan INT NOT NULL DEFAULT 0,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (id)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
            ];

            foreach ($schema as $sql) {
                $pdo->exec($sql);
            }

            $adminId = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
            if ($adminId === 0) {
                $stmt = $pdo->prepare('INSERT INTO users (nama, username, password, role) VALUES (?, ?, ?, ?)');
                $stmt->execute([$namaAdmin, $username, password_hash($password, PASSWORD_DEFAULT), 'admin']);
                $adminId = (int) $pdo->lastInsertId();
            } else {
                $adminId = (int) $pdo->query('SELECT id FROM users ORDER BY id ASC LIMIT 1')->fetchColumn();
            }

            $profileCount = (int) $pdo->query('SELECT COUNT(*) FROM profil_usaha')->fetchColumn();
            if ($profileCount === 0) {
                $stmt = $pdo->prepare('INSERT INTO profil_usaha (nama_usaha, deskripsi, alamat, telepon, email, instagram, logo)
                    VALUES (?, ?, ?, ?, ?, ?, ?)');
                $stmt->execute([
                    'Sepatu Prohana',
                    "Sepatu Prohana adalah UMKM pembuat sepatu handmade yang berdiri sejak 2016. Kami menghadirkan sepatu kulit berkualitas dengan jahitan rapi, material pilihan, dan desain yang nyaman digunakan sehari-hari.\n\nSetiap pasang sepatu dikerjakan oleh pengrajin lokal dengan penuh ketelitian, mulai dari pemilihan kulit, pemotongan pola, perakitan sol, hingga penyelesaian akhir. Kami melayani pembelian langsung, pesanan custom, dan pengiriman ke seluruh Indonesia.",
                    'Jl. Raya Prohana No. 18, Kel. Sukamaju, Kec. Cibiru, Bandung, Jawa Barat 40615',
                    '0812-3456-7890',
                    'halo@sepatuprohana.id',
                    '@sepatuprohana',
                    'logo-prohana.png',
                ]);
            }

            $photoCount = (int) $pdo->query('SELECT COUNT(*) FROM foto_produk')->fetchColumn();
            if ($photoCount === 0) {
                $photos = [
                    ['produk-1.jpg', 'Sepatu Monk Strap Kulit', 1],
                    ['produk-2.jpg', 'Derby Kulit Cokelat', 2],
                    ['produk-3.jpg', 'Boot Kulit Premium', 3],
                    ['produk-4.jpg', 'Boot Wanita Elegan', 4],
                ];
                $stmt = $pdo->prepare('INSERT INTO foto_produk (file, caption, urutan) VALUES (?, ?, ?)');
                foreach ($photos as $photo) {
                    $stmt->execute($photo);
                }
            }

            $trxCount = (int) $pdo->query('SELECT COUNT(*) FROM transaksi')->fetchColumn();
            if ($includeSample && $trxCount === 0) {
                $incomes = [
                    ['Penjualan sepatu kulit pria premium', 4500000],
                    ['Penjualan sneakers wanita koleksi terbaru', 3200000],
                    ['Pelunasan pesanan sepatu custom', 2700000],
                    ['Penjualan sepatu formal anak', 1800000],
                    ['Penjualan melalui marketplace', 2400000],
                    ['DP pesanan sepatu sekolah', 1500000],
                    ['Penjualan loafer kulit handmade', 3600000],
                    ['Pendapatan jasa reparasi sepatu', 850000],
                    ['Penjualan sepatu pantofel', 2900000],
                    ['Tambahan modal pemilik', 5000000],
                ];
                $expenses = [
                    ['Pembelian kulit sapi premium', 1900000],
                    ['Pembelian sol karet dan lem', 850000],
                    ['Gaji pengrajin sepatu', 1750000],
                    ['Pembayaran listrik dan air workshop', 420000],
                    ['Pembelian benang jahit dan aksesoris', 380000],
                    ['Biaya iklan marketplace', 300000],
                    ['Pembelian kemasan sepatu', 450000],
                    ['Transportasi pengiriman pesanan', 260000],
                    ['Sewa workshop bulanan', 1200000],
                    ['Biaya perawatan mesin jahit', 350000],
                ];

                $pdo->beginTransaction();
                $insert = $pdo->prepare('INSERT INTO transaksi (nomor_transaksi, tanggal, jenis, keterangan, nominal, nota, user_id) VALUES (?, ?, ?, ?, ?, NULL, ?)');
                $counters = [];
                $currentYear = (int) date('Y');
                $currentMonth = (int) date('n');
                $today = (int) date('j');

                for ($year = $currentYear - 1; $year <= $currentYear; $year++) {
                    $lastMonth = $year === $currentYear ? $currentMonth : 12;
                    for ($month = 1; $month <= $lastMonth; $month++) {
                        $lastDayOfMonth = (int) date('t', strtotime(sprintf('%04d-%02d-01', $year, $month)));
                        $maxDay = ($year === $currentYear && $month === $currentMonth) ? min($today, $lastDayOfMonth) : $lastDayOfMonth;

                        $plan = [
                            ['penerimaan', 3, $incomes, [3, 11, 21]],
                            ['pengeluaran', 2, $expenses, [6, 18]],
                        ];

                        foreach ($plan as [$jenis, $qty, $source, $days]) {
                            for ($n = 0; $n < $qty; $n++) {
                                $day = min($days[$n] ?? $maxDay, $maxDay);
                                if ($day < 1) {
                                    $day = 1;
                                }
                                $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
                                $yearFactor = 1 + (($year - ($currentYear - 1)) * 0.12);
                                $index = ($year + $month + $n * 3 + ($jenis === 'pengeluaran' ? 4 : 0)) % count($source);
                                [$label, $base] = $source[$index];
                                $factor = $yearFactor * (1 + (($month % 4) * 0.045) + ($n * 0.06));
                                $nominal = (int) (round(($base * $factor) / 1000) * 1000);

                                $prefix = ($jenis === 'pengeluaran' ? 'KK' : 'KM') . '-' . date('Ymd', strtotime($date)) . '-';
                                $counters[$prefix] = ($counters[$prefix] ?? 0) + 1;
                                $nomor = $prefix . str_pad((string) $counters[$prefix], 4, '0', STR_PAD_LEFT);

                                $insert->execute([$nomor, $date, $jenis, $label, $nominal, $adminId]);
                            }
                        }
                    }
                }
                $pdo->commit();
            }

            if (!is_dir(BASE_PATH . '/storage')) {
                @mkdir(BASE_PATH . '/storage', 0775, true);
            }
            @file_put_contents(BASE_PATH . '/storage/installed.lock', 'Terpasang pada ' . date('Y-m-d H:i:s'));

            $_SESSION['install_success'] = true;
            redirect('install.php?selesai=1');
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Instalasi: ' . $e->getMessage());
            $error = APP_DEBUG ? $e->getMessage() : 'Instalasi gagal. Periksa izin folder dan konfigurasi database, lalu coba lagi.';
        }
    }
}

$success = isset($_GET['selesai']) && !empty($_SESSION['install_success']) && $installed === false;
if ($success) {
    $installed = true;
    unset($_SESSION['install_success']);
}

$logo = asset('img/logo-prohana.png');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c1b33">
    <title>Instalasi &middot; <?= e(APP_NAME) ?> <?= e(UMKM_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="install-page">
    <div class="install-card">
        <div class="install-head">
            <img src="<?= e($logo) ?>" alt="Logo Sepatu Prohana">
            <div>
                <h1><?= $installed ? 'Sistem Siap Digunakan' : 'Instalasi SIAP Kas' ?></h1>
                <p><?= e(UMKM_NAME) ?> &middot; Sistem Informasi Akuntansi Penerimaan &amp; Pengeluaran Kas</p>
            </div>
        </div>
        <div class="install-body">
            <div class="install-steps">
                <span class="install-step <?= !$dbError ? 'done' : '' ?>"><i class="bi bi-database"></i> Koneksi Database</span>
                <span class="install-step <?= $installed ? 'done' : '' ?>"><i class="bi bi-table"></i> Struktur Tabel</span>
                <span class="install-step <?= $installed ? 'done' : '' ?>"><i class="bi bi-person-badge"></i> Akun Administrator</span>
                <span class="install-step <?= $installed ? 'done' : '' ?>"><i class="bi bi-check2-circle"></i> Selesai</span>
            </div>

            <?php if ($installed): ?>
                <div class="install-installed">
                    <div class="empty-icon" style="background:var(--success-soft);color:var(--success)"><i class="bi bi-check2-circle"></i></div>
                    <h2 class="fw-800" style="font-size:22px;letter-spacing:-.5px">Instalasi berhasil</h2>
                    <p class="text-muted-app" style="max-width:460px;margin:8px auto 22px">
                        Database, tabel, akun administrator, profil usaha, dan data awal sudah siap.
                        Silakan masuk menggunakan akun administrator yang telah dibuat.
                    </p>
                    <a href="<?= e(url('login.php')) ?>" class="btn btn-navy btn-lg"><i class="bi bi-box-arrow-in-right"></i> Masuk ke Aplikasi</a>
                </div>
            <?php else: ?>
                <?php if ($dbError !== ''): ?>
                    <div class="alert app-alert alert-danger"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($dbError) ?></div></div>
                <?php endif; ?>
                <?php if ($error !== ''): ?>
                    <div class="alert app-alert alert-danger"><i class="bi bi-exclamation-octagon-fill"></i><div><?= e($error) ?></div></div>
                <?php endif; ?>

                <div class="box-note mb-4">
                    <i class="bi bi-info-circle-fill"></i>
                    <span>Instalasi akan membuat database <strong><?= e(DB_NAME) ?></strong> pada server
                        <strong><?= e(DB_HOST) ?>:<?= e(DB_PORT) ?></strong> dengan user <strong><?= e(DB_USER) ?></strong>.
                        Pastikan layanan MySQL pada XAMPP sudah berjalan. Kredensial dapat diubah di
                        <code>config/config.php</code>.</span>
                </div>

                <form method="post" action="<?= e(url('install.php')) ?>" data-submit-once>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="nama_admin">Nama administrator <span class="req">*</span></label>
                            <input type="text" class="form-control" id="nama_admin" name="nama_admin"
                                   value="<?= e(post('nama_admin', 'Administrator')) ?>" maxlength="100" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="username">Username <span class="req">*</span></label>
                            <input type="text" class="form-control" id="username" name="username"
                                   value="<?= e(post('username', 'admin')) ?>" maxlength="50" required>
                            <div class="form-text">Huruf, angka, titik, garis bawah, atau minus (3–50 karakter).</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password">Password <span class="req">*</span></label>
                            <div class="password-wrap">
                                <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                                <button type="button" class="password-toggle" data-password-toggle="#password" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="password_confirm">Konfirmasi password <span class="req">*</span></label>
                            <div class="password-wrap">
                                <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="6" required>
                                <button type="button" class="password-toggle" data-password-toggle="#password_confirm" aria-label="Tampilkan password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="sample_data" name="sample_data" checked>
                                <label class="form-check-label" for="sample_data">
                                    Sertakan data contoh transaksi 2 tahun terakhir
                                </label>
                                <div class="form-text">Data contoh membantu melihat grafik dan laporan. Anda dapat menghapusnya kapan saja.</div>
                            </div>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2 flex-wrap mt-4 pt-3 border-top">
                        <a href="<?= e(url('login.php')) ?>" class="text-muted-app small">Sudah terpasang? Masuk di sini</a>
                        <button type="submit" class="btn btn-navy btn-lg"><i class="bi bi-play-fill"></i> Jalankan Instalasi</button>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>
<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
