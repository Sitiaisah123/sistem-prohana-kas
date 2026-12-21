<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';
require_guest();

// Pastikan sistem sudah terpasang.
try {
    db()->query('SELECT 1 FROM users LIMIT 1');
} catch (PDOException $e) {
    redirect('install.php');
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf('login.php');
    $username = trim((string) post('username'));
    $password = (string) post('password');
    $locked = login_is_locked();

    if ($locked > 0) {
        $error = 'Terlalu banyak percobaan masuk. Coba lagi dalam ' . $locked . ' detik.';
    } elseif ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, (string) $user['password'])) {
            clear_login_failures();
            login_user($user);
            flash('success', 'Selamat datang kembali, <strong>' . e($user['nama']) . '</strong>.');
            $target = $_SESSION['redirect_after_login'] ?? '';
            unset($_SESSION['redirect_after_login']);
            if (is_string($target) && str_starts_with($target, '/') && !str_starts_with($target, '//')) {
                header('Location: ' . $target);
                exit;
            }
            redirect('index.php');
        }

        register_login_failure();
        $error = 'Username atau password tidak sesuai. Silakan periksa kembali.';
    }
}

$flashMessages = get_flashes();
$profil = null;
try {
    $profil = get_profil();
} catch (Throwable $e) {
    $profil = ['nama_usaha' => UMKM_NAME, 'logo' => null];
}
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0c1b33">
    <title>Masuk &middot; <?= e(APP_NAME) ?> <?= e(UMKM_NAME) ?></title>
    <link rel="icon" type="image/png" href="<?= e(asset('img/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('vendor/bootstrap-icons/bootstrap-icons.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body>
<div class="login-page">
    <section class="login-visual">
        <div class="login-brand">
            <img src="<?= e(logo_url($profil)) ?>" alt="Logo Sepatu Prohana">
            <div>
                <small>UMKM Sepatu</small>
                <strong>Prohana</strong>
            </div>
        </div>

        <div class="login-quote">
            <span class="quote-mark">&ldquo;</span>
            <h1>Kas rapi,<br>usaha <span>tumbuh</span>.</h1>
            <p>Catat setiap penerimaan dan pengeluaran kas Sepatu Prohana dalam satu sistem yang
                terintegrasi. Pantau arus kas, unduh laporan, dan ambil keputusan usaha dengan lebih percaya diri.</p>
        </div>

        <div class="login-features">
            <span class="login-feature"><i class="bi bi-shield-check"></i> Data aman</span>
            <span class="login-feature"><i class="bi bi-graph-up-arrow"></i> Grafik otomatis</span>
            <span class="login-feature"><i class="bi bi-file-earmark-pdf"></i> Laporan PDF</span>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-card">
            <div class="mobile-brand">
                <img src="<?= e(logo_url($profil)) ?>" alt="Logo Sepatu Prohana">
                <div>
                    <small class="d-block text-muted-app" style="font-size:9.5px;letter-spacing:1.8px;text-transform:uppercase;font-weight:700">UMKM Sepatu</small>
                    <strong>Prohana</strong>
                </div>
            </div>

            <span class="login-eyebrow"><i class="bi bi-lock-fill"></i> Area Administrator</span>
            <h2>Selamat datang kembali</h2>
            <p>Masuk untuk mengelola pencatatan kas <?= e(UMKM_NAME) ?>.</p>

            <?php foreach ($flashMessages as $flash): ?>
                <div class="alert app-alert alert-<?= e(in_array($flash['type'], ['success', 'danger', 'warning', 'info'], true) ? $flash['type'] : 'info') ?> mb-3">
                    <i class="bi bi-info-circle-fill"></i>
                    <div><?= $flash['message'] ?></div>
                </div>
            <?php endforeach; ?>

            <?php if ($error !== ''): ?>
                <div class="alert app-alert alert-danger mb-3" role="alert">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <div><?= e($error) ?></div>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(url('login.php')) ?>" data-submit-once autocomplete="on" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input type="text" class="form-control" id="username" name="username"
                               value="<?= e($username) ?>" placeholder="Masukkan username" required
                               autocomplete="username" autofocus>
                    </div>
                </div>
                <div class="mb-2">
                    <label for="password" class="form-label">Password</label>
                    <div class="password-wrap">
                        <input type="password" class="form-control" id="password" name="password"
                               placeholder="Masukkan password" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle="#password" aria-label="Tampilkan password">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="login-meta">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="1" id="remember" disabled>
                        <label class="form-check-label" for="remember">Sesi aman aktif otomatis</label>
                    </div>
                    <a href="<?= e(url('install.php')) ?>">Butuh bantuan?</a>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-1"></i> Masuk ke Dashboard
                </button>
            </form>

            <div class="login-security">
                <i class="bi bi-shield-lock-fill"></i>
                <span>Halaman ini hanya untuk administrator. Jangan bagikan username dan password kepada orang lain.</span>
            </div>

            <div class="login-footer">
                &copy; <?= date('Y') ?> <?= e(UMKM_NAME) ?> &middot; <?= e(APP_NAME) ?>
            </div>
        </div>
    </section>
</div>

<script src="<?= e(asset('vendor/bootstrap.bundle.min.js')) ?>"></script>
<script src="<?= e(asset('js/app.js')) ?>"></script>
</body>
</html>
