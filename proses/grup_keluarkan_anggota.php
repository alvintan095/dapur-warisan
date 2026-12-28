<?php
/**
 * Keluarkan anggota (POST grup_id, user_id) — hanya pembuat grup.
 * Resep milik anggota tersebut berhenti dibagikan ke grup.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$grupId = post_int('grup_id', 1, PHP_INT_MAX);
$kembali = '../' . ($grupId ? PAGE_GRUP_DETAIL . '?id=' . $grupId : PAGE_GRUP);

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$targetId = post_int('user_id', 1, PHP_INT_MAX);
try {
    $g = $grupId ? grup_untuk_anggota($koneksi, $grupId, current_user_id()) : null;
    if (!$g || !$g['saya_pembuat']) {
        gagal('Hanya pembuat grup yang dapat mengeluarkan anggota.', $kembali);
    }
    if (!$targetId || $targetId === current_user_id()) {
        gagal('Anggota tidak valid.', $kembali);
    }
    $target = query_satu(
        $koneksi,
        'SELECT u.nama FROM anggota_grup ga JOIN pengguna u ON u.id_pengguna = ga.id_pengguna WHERE ga.id_grup = ? AND ga.id_pengguna = ?',
        'ii',
        [$grupId, $targetId]
    );
    if (!$target) {
        gagal('Pengguna tersebut bukan anggota grup ini.', $kembali);
    }
    hapus_anggota_grup($koneksi, $grupId, $targetId);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Keluarkan anggota gagal', $kembali);
}

catat_aktivitas($koneksi, $grupId, 'mengeluarkan', $target['nama']);
berhasil($target['nama'] . ' telah dikeluarkan dari grup.', $kembali);
