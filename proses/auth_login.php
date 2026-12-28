<?php
/**
 * Proses masuk: POST email & password -> verifikasi -> simpan sesi -> redirect.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

const LOGIN_MAKS_PERCOBAAN = 5;
const LOGIN_JEDA_DETIK = 300;
// Hash acak untuk menyamakan waktu respons ketika email tidak terdaftar
const HASH_PENYAMAR = '$2y$10$i6m2Ie86KEBHviBi42ynTOvcMee.9eqPIXs9dKTFuI8O.5r9kzZyK';

$halamanLogin = '../' . PAGE_LOGIN;

require_post($halamanLogin);
require_csrf($halamanLogin);

/* ---------- Batasi percobaan masuk ---------- */
$terkunciSampai = (int) ($_SESSION['login_terkunci_sampai'] ?? 0);
if ($terkunciSampai > time()) {
    $menit = (int) ceil(($terkunciSampai - time()) / 60);
    gagal("Terlalu banyak percobaan masuk. Silakan coba lagi dalam {$menit} menit.", $halamanLogin);
}

/* ---------- Validasi input ---------- */
$email = mb_strtolower(post_string('email'));
$password = post_string('password', false);
set_old(['form' => 'masuk', 'email' => $email]);

$errors = [];
if ($email === '') {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    $errors[] = 'Format email tidak valid.';
}
if ($password === '') {
    $errors[] = 'Kata sandi wajib diisi.';
}
if ($errors) {
    gagal($errors, $halamanLogin);
}

/* ---------- Cek pengguna ---------- */
try {
    $user = query_satu($koneksi, 'SELECT id_pengguna AS id, nama, email, kata_sandi AS password FROM pengguna WHERE email = ? LIMIT 1', 's', [$email]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Login gagal (query)', $halamanLogin);
}

$cocok = password_verify($password, $user['password'] ?? HASH_PENYAMAR);

if (!$user || !$cocok) {
    $jumlahGagal = (int) ($_SESSION['login_gagal'] ?? 0) + 1;
    if ($jumlahGagal >= LOGIN_MAKS_PERCOBAAN) {
        unset($_SESSION['login_gagal']);
        $_SESSION['login_terkunci_sampai'] = time() + LOGIN_JEDA_DETIK;
        gagal('Terlalu banyak percobaan masuk. Silakan coba lagi dalam ' . (LOGIN_JEDA_DETIK / 60) . ' menit.', $halamanLogin);
    }
    $_SESSION['login_gagal'] = $jumlahGagal;
    gagal('Email atau kata sandi salah.', $halamanLogin);
}

/* ---------- Login berhasil ---------- */
try {
    if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
        eksekusi($koneksi, 'UPDATE pengguna SET kata_sandi = ? WHERE id_pengguna = ?', 'si', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    eksekusi($koneksi, 'UPDATE pengguna SET terakhir_masuk_pada = NOW() WHERE id_pengguna = ?', 'i', [$user['id']]);
} catch (mysqli_sql_exception $e) {
    // Tidak fatal: pengguna tetap boleh masuk
    error_log('[Dapur Warisan] Gagal memperbarui data login: ' . $e->getMessage());
}

set_user_session($user);
berhasil('Selamat datang kembali, ' . $user['nama'] . '!', tujuan_setelah_masuk('../'));
