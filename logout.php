<?php
declare(strict_types=1);

require_once __DIR__ . '/config/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

verify_csrf('index.php');
logout_user();
session_start();
flash('success', 'Anda telah keluar dari sistem. Sampai jumpa kembali.');
redirect('login.php');
