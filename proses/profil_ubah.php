<?php
/**
 * Ubah nama & email profil (POST nama, email).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kembali = '../' . PAGE_PROFIL;

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$userId = current_user_id();
$nama = satu_baris(post_string('nama'));
$email = mb_strtolower(post_string('email'));

try {
    $errors = [];
    if ($nama === '' || mb_strlen($nama) > 100) {
        $errors[] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
        $errors[] = 'Format email tidak valid.';
    } elseif (query_satu($koneksi, 'SELECT 1 FROM pengguna WHERE email = ? AND id_pengguna <> ?', 'si', [$email, $userId])) {
        $errors[] = 'Email sudah dipakai akun lain.';
    }
    if ($errors) {
        gagal($errors, $kembali);
    }
    eksekusi($koneksi, 'UPDATE pengguna SET nama = ?, email = ? WHERE id_pengguna = ?', 'ssi', [$nama, $email, $userId]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Simpan profil gagal', $kembali);
}

$_SESSION['user']['nama'] = $nama;
$_SESSION['user']['email'] = $email;
berhasil('Profil diperbarui.', $kembali);
