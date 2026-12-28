<?php
/**
 * Proses daftar akun: hanya nama, email, dan kata sandi.
 * Tidak ada kode referal dan tidak ada grup yang dibuat otomatis;
 * akun baru mendapat kategori bawaan pribadinya.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$halamanDaftar = '../' . PAGE_LOGIN . '?tab=daftar';

require_post($halamanDaftar);
require_csrf($halamanDaftar);

$nama = satu_baris(post_string('nama'));
$email = mb_strtolower(post_string('email'));
$password = post_string('password', false);
set_old(['form' => 'daftar', 'nama' => $nama, 'email' => $email]);

$errors = [];
if ($nama === '') {
    $errors[] = 'Nama wajib diisi.';
} elseif (mb_strlen($nama) > 100) {
    $errors[] = 'Nama maksimal 100 karakter.';
}
if ($email === '') {
    $errors[] = 'Email wajib diisi.';
} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
    $errors[] = 'Format email tidak valid.';
}
if ($errorSandi = validasi_password($password)) {
    $errors[] = $errorSandi;
}
if ($errors) {
    gagal($errors, $halamanDaftar);
}

try {
    if (query_satu($koneksi, 'SELECT 1 FROM pengguna WHERE email = ?', 's', [$email])) {
        gagal('Email sudah terdaftar. Silakan masuk.', $halamanDaftar);
    }
    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'INSERT INTO pengguna (nama, email, kata_sandi, terakhir_masuk_pada) VALUES (?, ?, ?, NOW())',
        'sss',
        [$nama, $email, password_hash($password, PASSWORD_DEFAULT)]
    );
    $user = ['id' => $koneksi->insert_id, 'nama' => $nama, 'email' => $email];
    buat_kategori_bawaan($koneksi, (int) $user['id']);
    $koneksi->commit();
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    gagal_server($e, 'Pendaftaran gagal', $halamanDaftar);
}

set_user_session($user);
berhasil('Akun berhasil dibuat. Selamat datang, ' . $nama . '!', tujuan_setelah_masuk('../'));
