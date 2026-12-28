<?php
/**
 * Proses ubah resep (multipart/form-data). Field sama dengan resep_tambah.php + `id`.
 * Hanya pemilik resep yang boleh mengubah.
 * Revisi 2: nama resep (`judul`) tidak dapat diubah — nilai yang dikirim diabaikan dan nama lama dipertahankan (kolom resep.nama_resep tidak ikut di-UPDATE).
 * Foto lama dipertahankan bila tidak ada foto baru.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/upload.php';

$resepId = post_int('id', 1, PHP_INT_MAX);
$halamanForm = '../' . PAGE_RESEP_FORM . ($resepId ? '?id=' . $resepId : '');

require_login('../' . PAGE_LOGIN);
require_post($halamanForm);
cek_ukuran_kiriman($halamanForm);
require_csrf($halamanForm);

$userId = current_user_id();

try {
    $lama = $resepId ? resep_milik($koneksi, $resepId, $userId) : null;
    if (!$lama) {
        gagal('Resep tidak ditemukan, atau hanya pemilik resep yang dapat mengubahnya.', '../' . PAGE_RESEP);
    }
    [$d, $errors] = ambil_input_resep($koneksi, $userId, (string) $lama['judul']);
    $grupLama = grup_resep($koneksi, $resepId);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Validasi resep gagal', $halamanForm);
}
set_old(old_resep($d));

if ($errors) {
    gagal($errors, $halamanForm);
}

[$fotoBaru, $errorFoto] = simpan_foto_resep($_FILES['foto'] ?? null);
if ($errorFoto !== null) {
    gagal($errorFoto, $halamanForm);
}
$foto = $fotoBaru ?? $lama['foto'];

try {
    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'UPDATE resep SET id_kategori = ?, deskripsi = ?, waktu_menit = ?, porsi = ?,
                tingkat_kesulitan = ?, asal = ?, cerita = ?, foto = ?
         WHERE id_resep = ? AND id_pengguna = ?',
        'isiissssii',
        [$d['kategori_id'], $d['deskripsi'] ?: null, $d['waktu_masak'], $d['porsi'], $d['tingkat_kesulitan'],
         $d['asal'] ?: null, $d['cerita'] ?: null, $foto, $resepId, $userId]
    );
    simpan_bahan($koneksi, $resepId, $d['bahan']);
    simpan_langkah($koneksi, $resepId, $d['langkah']);
    simpan_bagikan_grup($koneksi, $resepId, $d['grup']);
    $koneksi->commit();
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    hapus_foto_resep($fotoBaru);
    gagal_server($e, 'Ubah resep gagal', $halamanForm);
}

if ($fotoBaru !== null) {
    hapus_foto_resep($lama['foto']); // foto lama yang diunggah (URL luar diabaikan)
}
clear_old();
catat_aktivitas_banyak($koneksi, array_values(array_diff($d['grup'], $grupLama)), 'membagikan resep', $d['judul']);
catat_aktivitas_banyak($koneksi, array_values(array_intersect($d['grup'], $grupLama)), 'mengubah resep', $d['judul']);
berhasil('Resep "' . $d['judul'] . '" berhasil diperbarui.', '../' . PAGE_RESEP_DETAIL . '?id=' . $resepId);
