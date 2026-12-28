<?php
/**
 * Memulai sesi dengan pengaturan cookie yang aman + batas waktu diam.
 */
declare(strict_types=1);

const SESI_MAKS_DIAM = 7200; // detik (2 jam tanpa aktivitas -> keluar otomatis)

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('DAPURWARISAN');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

if (isset($_SESSION['user'], $_SESSION['aktivitas_terakhir'])
    && time() - (int) $_SESSION['aktivitas_terakhir'] > SESI_MAKS_DIAM) {
    $_SESSION = [];
    session_regenerate_id(true);
    $_SESSION['flash'] = ['tipe' => 'error', 'pesan' => ['Sesi Anda telah berakhir. Silakan masuk kembali.']];
}
$_SESSION['aktivitas_terakhir'] = time();
