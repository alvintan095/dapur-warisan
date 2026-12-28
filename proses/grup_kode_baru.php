<?php
/**
 * Buat kode undangan baru (POST grup_id) — hanya pembuat grup. Kode & tautan lama langsung tidak berlaku.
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
        gagal('Hanya pembuat grup yang dapat membuat kode undangan baru.', $kembali);
    }
    $kode = buat_kode_undangan($koneksi);
    eksekusi($koneksi, 'UPDATE grup SET kode_undangan = ? WHERE id_grup = ? AND id_pembuat = ?', 'sii', [$kode, $grupId, current_user_id()]);
} catch (Throwable $e) {
    gagal_server($e, 'Buat kode undangan gagal', $kembali);
}

berhasil('Kode undangan baru: ' . $kode . '. Kode dan tautan lama tidak berlaku lagi.', $kembali);
