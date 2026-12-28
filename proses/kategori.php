<?php
/**
 * Kelola kategori pribadi. POST aksi=tambah (nama) | ubah (id, nama) | hapus (id), kembali.
 * Resep pada kategori yang dihapus dipindahkan ke kategori pertama yang tersisa.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kembali = alamat_kembali('../' . PAGE_RESEP);

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$userId = current_user_id();
$aksi = post_string('aksi');
$nama = satu_baris(post_string('nama'));
$id = post_int('id', 1, PHP_INT_MAX);

function validasi_nama_kategori(mysqli $db, int $userId, string $nama, string $kembali, int $kecualiId = 0): void
{
    if ($nama === '') {
        gagal('Nama kategori tidak boleh kosong.', $kembali);
    }
    if (mb_strlen($nama) > 50) {
        gagal('Nama kategori maksimal 50 karakter.', $kembali);
    }
    if (in_array(mb_strtolower($nama), ['semua', 'semua kategori'], true)) {
        gagal('"Semua" adalah nama khusus untuk menampilkan seluruh resep.', $kembali);
    }
    if (query_satu($db, 'SELECT 1 FROM kategori_resep WHERE id_pengguna = ? AND nama_kategori = ? AND id_kategori <> ?', 'isi', [$userId, $nama, $kecualiId])) {
        gagal('Kategori "' . $nama . '" sudah ada.', $kembali);
    }
}

try {
    $kategori = $id ? query_satu($koneksi, 'SELECT id_kategori AS id, nama_kategori AS nama FROM kategori_resep WHERE id_kategori = ? AND id_pengguna = ?', 'ii', [$id, $userId]) : null;

    switch ($aksi) {
        case 'tambah':
            validasi_nama_kategori($koneksi, $userId, $nama, $kembali);
            eksekusi(
                $koneksi,
                'INSERT INTO kategori_resep (id_pengguna, nama_kategori, urutan)
                 SELECT ?, ?, COALESCE(MAX(urutan), 0) + 1 FROM kategori_resep WHERE id_pengguna = ?',
                'isi',
                [$userId, $nama, $userId]
            );
            berhasil('Kategori "' . $nama . '" berhasil ditambahkan.', $kembali);

        case 'ubah':
            if (!$kategori) {
                gagal('Kategori tidak ditemukan.', $kembali);
            }
            if ($nama === $kategori['nama']) {
                berhasil('Nama kategori belum diubah.', $kembali);
            }
            validasi_nama_kategori($koneksi, $userId, $nama, $kembali, (int) $kategori['id']);
            eksekusi($koneksi, 'UPDATE kategori_resep SET nama_kategori = ? WHERE id_kategori = ? AND id_pengguna = ?', 'sii', [$nama, $kategori['id'], $userId]);
            berhasil('Kategori "' . $kategori['nama'] . '" diubah menjadi "' . $nama . '".', '../' . PAGE_RESEP . '?kategori=' . rawurlencode($nama));

        case 'hapus':
            if (!$kategori) {
                gagal('Kategori tidak ditemukan.', $kembali);
            }
            $pengganti = query_satu(
                $koneksi,
                'SELECT id_kategori AS id, nama_kategori AS nama FROM kategori_resep WHERE id_pengguna = ? AND id_kategori <> ? ORDER BY urutan, id_kategori LIMIT 1',
                'ii',
                [$userId, $kategori['id']]
            );
            if (!$pengganti) {
                gagal('Minimal harus ada satu kategori.', $kembali);
            }
            $koneksi->begin_transaction();
            eksekusi($koneksi, 'UPDATE resep SET id_kategori = ? WHERE id_kategori = ? AND id_pengguna = ?', 'iii', [$pengganti['id'], $kategori['id'], $userId]);
            eksekusi($koneksi, 'DELETE FROM kategori_resep WHERE id_kategori = ? AND id_pengguna = ?', 'ii', [$kategori['id'], $userId]);
            $koneksi->commit();
            berhasil('Kategori "' . $kategori['nama'] . '" dihapus. Resepnya dipindahkan ke "' . $pengganti['nama'] . '".', '../' . PAGE_RESEP);

        default:
            gagal('Aksi kategori tidak dikenal.', $kembali);
    }
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    gagal_server($e, 'Kelola kategori gagal', $kembali);
}
