<?php
/**
 * Proses hapus resep (POST id), hanya pemilik.
 * Bahan, favorit, jadwal menu, dan status berbagi ikut terhapus (ON DELETE CASCADE).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/upload.php';

$halamanKoleksi = '../' . PAGE_RESEP;

require_login('../' . PAGE_LOGIN);
require_post($halamanKoleksi);
require_csrf($halamanKoleksi);

$resepId = post_int('id', 1, PHP_INT_MAX);

try {
    $resep = $resepId ? resep_milik($koneksi, $resepId, current_user_id()) : null;
    if (!$resep) {
        gagal('Resep tidak ditemukan, atau hanya pemilik resep yang dapat menghapusnya.', $halamanKoleksi);
    }
    $grup = grup_resep($koneksi, $resepId);
    eksekusi($koneksi, 'DELETE FROM resep WHERE id_resep = ? AND id_pengguna = ?', 'ii', [$resepId, current_user_id()]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Hapus resep gagal', $halamanKoleksi);
}

hapus_foto_resep($resep['foto']);
catat_aktivitas_banyak($koneksi, $grup, 'menghapus resep', $resep['judul']);
berhasil('Resep "' . $resep['judul'] . '" dihapus.', $halamanKoleksi);
