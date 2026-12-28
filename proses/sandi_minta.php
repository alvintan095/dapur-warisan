<?php
/**
 * Minta tautan verifikasi email untuk mengatur kata sandi.
 *  - mode=lupa   : dari halaman Lupa Kata Sandi (email diisi pengguna). Pesan selalu umum.
 *  - mode=profil : dari halaman Profil (email akun yang sedang masuk).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/sandi.php';

$mode = post_string('mode') === 'profil' ? 'profil' : 'lupa';
$kembali = '../' . ($mode === 'profil' ? PAGE_PROFIL : PAGE_LUPA_SANDI);

require_post($kembali);
require_csrf($kembali);

if ($mode === 'profil') {
    require_login('../' . PAGE_LOGIN);
    try {
        $user = query_satu($koneksi, 'SELECT id_pengguna AS id, nama, email FROM pengguna WHERE id_pengguna = ?', 'i', [current_user_id()]);
        $hasil = $user ? minta_tautan_sandi($koneksi, $user) : 'gagal';
    } catch (Throwable $e) {
        gagal_server($e, 'Permintaan verifikasi gagal', $kembali);
    }
    if ($hasil === 'terkirim') {
        berhasil('Tautan verifikasi telah dikirim ke ' . $user['email'] . '. Buka email tersebut untuk membuat kata sandi baru.', $kembali);
    }
    if ($hasil === 'dibatasi') {
        berhasil(PESAN_RESET_UMUM, $kembali);
    }
    gagal('Email verifikasi gagal dikirim. Coba lagi nanti.', $kembali);
}

/* ---------- mode lupa ---------- */
$email = mb_strtolower(post_string('email'));
set_old(['email' => $email]);
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    gagal('Masukkan alamat email yang valid.', $kembali);
}

try {
    $user = query_satu($koneksi, 'SELECT id_pengguna AS id, nama, email FROM pengguna WHERE email = ?', 's', [$email]);
    if ($user) {
        // Hasil (terkirim/dibatasi/gagal) sengaja tidak ditampilkan agar email terdaftar tidak bocor
        minta_tautan_sandi($koneksi, $user);
    }
} catch (Throwable $e) {
    error_log('[Dapur Warisan] Permintaan reset kata sandi gagal: ' . $e->getMessage());
}

clear_old();
berhasil(PESAN_RESET_UMUM, $kembali);
