<?php
/**
 * Buat grup baru (POST nama). Pembuat otomatis menjadi anggota; kode undangan dibuat server.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kembali = '../' . PAGE_GRUP;

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$nama = satu_baris(post_string('nama'));
if ($error = validasi_nama_grup($nama)) {
    set_old(['nama_grup' => $nama]);
    gagal($error, $kembali);
}

try {
    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'INSERT INTO grup (nama_grup, id_pembuat, kode_undangan) VALUES (?, ?, ?)',
        'sis',
        [$nama, current_user_id(), buat_kode_undangan($koneksi)]
    );
    $grupId = $koneksi->insert_id;
    eksekusi($koneksi, 'INSERT INTO anggota_grup (id_grup, id_pengguna) VALUES (?, ?)', 'ii', [$grupId, current_user_id()]);
    $koneksi->commit();
} catch (Throwable $e) {
    $koneksi->rollback();
    gagal_server($e, 'Buat grup gagal', $kembali);
}

catat_aktivitas($koneksi, $grupId, 'membuat grup', $nama);
berhasil('Grup "' . $nama . '" berhasil dibuat. Bagikan kode atau tautan undangan kepada anggota.', '../' . PAGE_GRUP_DETAIL . '?id=' . $grupId);
