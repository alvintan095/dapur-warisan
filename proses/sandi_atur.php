<?php
/**
 * Simpan kata sandi baru dari tautan verifikasi email.
 * Token ditandai terpakai, sesi lain milik pengguna tidak berlaku lagi (pengguna.sandi_diubah_pada).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/sandi.php';

$token = post_string('token');
$halamanAtur = '../' . PAGE_ATUR_SANDI . '?token=' . rawurlencode($token);

require_post('../' . PAGE_LUPA_SANDI);
require_csrf($halamanAtur);

try {
    $data = cari_token_sandi($koneksi, $token);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Pemeriksaan token gagal', '../' . PAGE_LUPA_SANDI);
}
if (!$data) {
    gagal('Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.', '../' . PAGE_LUPA_SANDI);
}

$password = post_string('password', false);
$ulang = post_string('password_ulang', false);
if ($errorSandi = validasi_password($password)) {
    gagal($errorSandi, $halamanAtur);
}
if (!hash_equals($password, $ulang)) {
    gagal('Ulangi kata sandi baru dengan isian yang sama.', $halamanAtur);
}

try {
    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'UPDATE pengguna SET kata_sandi = ?, sandi_diubah_pada = NOW() WHERE id_pengguna = ?',
        'si',
        [password_hash($password, PASSWORD_DEFAULT), $data['user_id']]
    );
    // Token ini dan token lain yang belum dipakai milik pengguna yang sama tidak berlaku lagi
    eksekusi($koneksi, 'UPDATE reset_kata_sandi SET dipakai_pada = NOW() WHERE id_pengguna = ? AND dipakai_pada IS NULL', 'i', [$data['user_id']]);
    $koneksi->commit();
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    gagal_server($e, 'Simpan kata sandi gagal', $halamanAtur);
}

// Sesi di peramban ini juga diakhiri; pengguna masuk ulang dengan kata sandi baru
if (is_logged_in()) {
    hapus_user_session();
}
unset($_SESSION['login_gagal'], $_SESSION['login_terkunci_sampai']);
berhasil('Kata sandi berhasil diubah. Silakan masuk.', '../' . PAGE_LOGIN);
