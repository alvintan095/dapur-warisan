<?php
/**
 * Gabung ke grup dengan kode undangan (POST kode).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kode = normalisasi_kode(post_string('kode'));
$kembali = '../' . PAGE_GABUNG . '?kode=' . rawurlencode($kode);

if (!is_logged_in()) {
    if ($kode !== '') {
        $_SESSION['gabung_kode'] = $kode;
    }
    gagal('Masuk atau daftar untuk bergabung ke grup.', '../' . PAGE_LOGIN);
}
require_post($kembali);
require_csrf($kembali);

try {
    $g = grup_dari_kode($koneksi, $kode);
    if (!$g) {
        gagal('Kode undangan tidak ditemukan atau sudah tidak berlaku.', '../' . PAGE_GRUP);
    }
    if (adalah_anggota($koneksi, $g['id'], current_user_id())) {
        berhasil('Anda sudah tergabung di grup ini.', '../' . PAGE_GRUP_DETAIL . '?id=' . $g['id']);
    }
    eksekusi($koneksi, 'INSERT IGNORE INTO anggota_grup (id_grup, id_pengguna) VALUES (?, ?)', 'ii', [$g['id'], current_user_id()]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Gabung grup gagal', $kembali);
}

catat_aktivitas($koneksi, $g['id'], 'bergabung ke grup', $g['nama']);
berhasil('Anda bergabung ke grup "' . $g['nama'] . '".', '../' . PAGE_GRUP_DETAIL . '?id=' . $g['id']);
