<?php
/**
 * Tambah/hapus favorit (POST resep_id, favorit=1|0, kembali).
 * Resep milik sendiri -> kolom resep.favorit; resep orang lain (dari grup) -> tabel favorit_resep.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kembali = alamat_kembali('../' . PAGE_RESEP);

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$resepId = post_int('resep_id', 1, PHP_INT_MAX);
$favorit = post_string('favorit') === '1';

try {
    $resep = $resepId ? resep_terlihat($koneksi, $resepId, current_user_id()) : null;
    if (!$resep) {
        gagal('Resep tidak ditemukan atau tidak lagi dibagikan kepada Anda.', $kembali);
    }
    if ($resep['milik_saya']) {
        // Resep milik sendiri: tanda favorit disimpan di kolom resep.favorit
        eksekusi($koneksi, 'UPDATE resep SET favorit = ? WHERE id_resep = ? AND id_pengguna = ?', 'iii', [$favorit ? 1 : 0, $resepId, current_user_id()]);
    } elseif ($favorit) {
        // Resep orang lain yang dibagikan lewat grup: favorit per pengguna di tabel favorit_resep
        eksekusi($koneksi, 'INSERT IGNORE INTO favorit_resep (id_pengguna, id_resep) VALUES (?, ?)', 'ii', [current_user_id(), $resepId]);
    } else {
        eksekusi($koneksi, 'DELETE FROM favorit_resep WHERE id_pengguna = ? AND id_resep = ?', 'ii', [current_user_id(), $resepId]);
    }
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Simpan favorit gagal', $kembali);
}

berhasil($favorit ? '"' . $resep['judul'] . '" ditambahkan ke favorit.' : '"' . $resep['judul'] . '" dihapus dari favorit.', $kembali);
