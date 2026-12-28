<?php
/**
 * Hapus grup (POST grup_id) — hanya pembuat grup.
 * Keanggotaan, status berbagi resep, dan aktivitas grup ikut terhapus (ON DELETE CASCADE);
 * resep anggota tetap tersimpan.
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
    if (!$g || !$g['saya_pembuat']) {
        gagal('Hanya pembuat grup yang dapat menghapus grup.', $kembali);
    }
    eksekusi($koneksi, 'DELETE FROM grup WHERE id_grup = ? AND id_pembuat = ?', 'ii', [$grupId, current_user_id()]);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Hapus grup gagal', $kembali);
}

berhasil('Grup "' . $g['nama'] . '" telah dihapus.', '../' . PAGE_GRUP);
