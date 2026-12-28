<?php
/**
 * Ganti nama grup (POST grup_id, nama) — hanya pembuat grup.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$grupId = post_int('grup_id', 1, PHP_INT_MAX);
$kembali = '../' . ($grupId ? PAGE_GRUP_DETAIL . '?id=' . $grupId : PAGE_GRUP);

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$nama = satu_baris(post_string('nama'));
try {
    $g = $grupId ? grup_untuk_anggota($koneksi, $grupId, current_user_id()) : null;
    if (!$g || !$g['saya_pembuat']) {
        gagal('Hanya pembuat grup yang dapat mengganti nama grup.', $kembali);
    }
    if ($error = validasi_nama_grup($nama)) {
        gagal($error, $kembali);
    }
    if ($nama === $g['nama']) {
        berhasil('Nama grup belum diubah.', $kembali);
    }
    eksekusi($koneksi, 'UPDATE grup SET nama_grup = ? WHERE id_grup = ? AND id_pembuat = ?', 'sii', [$nama, $grupId, current_user_id()]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Ganti nama grup gagal', $kembali);
}

catat_aktivitas($koneksi, $grupId, 'mengganti nama grup menjadi', $nama);
berhasil('Nama grup diubah menjadi "' . $nama . '".', $kembali);
