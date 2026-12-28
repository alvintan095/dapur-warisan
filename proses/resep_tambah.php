<?php
/**
 * Proses tambah resep (multipart/form-data).
 * Field: judul, kategori_id, waktu_masak, porsi, tingkat_kesulitan, deskripsi, asal, cerita,
 *        bahan[i][nama|jumlah|satuan|kelompok], langkah[], grup[] (opsional), foto (opsional).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/upload.php';

$halamanForm = '../' . PAGE_RESEP_FORM;

require_login('../' . PAGE_LOGIN);
require_post($halamanForm);
cek_ukuran_kiriman($halamanForm);
require_csrf($halamanForm);

$userId = current_user_id();

try {
    [$d, $errors] = ambil_input_resep($koneksi, $userId);
} catch (mysqli_sql_exception $e) {
    gagal_server($e, 'Validasi resep gagal', $halamanForm);
}
set_old(old_resep($d));

// Foto baru diproses setelah data teks valid agar tidak ada file yatim
if ($errors) {
    gagal($errors, $halamanForm);
}

[$foto, $errorFoto] = simpan_foto_resep($_FILES['foto'] ?? null);
if ($errorFoto !== null) {
    gagal($errorFoto, $halamanForm);
}

try {
    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'INSERT INTO resep (id_pengguna, id_kategori, nama_resep, deskripsi, porsi, waktu_menit,
                            tingkat_kesulitan, asal, cerita, foto)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        'iissiissss',
        [$userId, $d['kategori_id'], $d['judul'], $d['deskripsi'] ?: null, $d['porsi'], $d['waktu_masak'],
         $d['tingkat_kesulitan'], $d['asal'] ?: null, $d['cerita'] ?: null, $foto]
    );
    $resepId = $koneksi->insert_id;
    simpan_bahan($koneksi, $resepId, $d['bahan']);
    simpan_langkah($koneksi, $resepId, $d['langkah']);
    simpan_bagikan_grup($koneksi, $resepId, $d['grup']);
    $koneksi->commit();
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    hapus_foto_resep($foto);
    gagal_server($e, 'Simpan resep gagal', $halamanForm);
}

clear_old();
catat_aktivitas_banyak($koneksi, $d['grup'], 'membagikan resep', $d['judul']);
berhasil('Resep "' . $d['judul'] . '" berhasil ditambahkan.', '../' . PAGE_RESEP_DETAIL . '?id=' . $resepId);
