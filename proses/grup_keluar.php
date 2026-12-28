<?php
/**
 * Keluar dari grup (POST grup_id). Pembuat grup tidak dapat keluar; ia harus menghapus grup.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$grupId = post_int('grup_id', 1, PHP_INT_MAX);
$kembali = '../' . ($grupId ? PAGE_GRUP_DETAIL . '?id=' . $grupId : PAGE_GRUP);

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

try {
    $g = $grupId ? grup_untuk_anggota($koneksi, $grupId, current_user_id()) : null;
    if (!$g) {
        gagal('Grup tidak ditemukan atau Anda bukan anggota grup tersebut.', '../' . PAGE_GRUP);
    }
    if ($g['saya_pembuat']) {
        gagal('Pembuat grup tidak dapat keluar. Hapus grup bila tidak lagi digunakan.', $kembali);
    }
    hapus_anggota_grup($koneksi, $grupId, current_user_id());
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Keluar grup gagal', $kembali);
}

catat_aktivitas($koneksi, $grupId, 'keluar dari grup', $g['nama']);
berhasil('Anda telah keluar dari grup "' . $g['nama'] . '".', '../' . PAGE_GRUP);
