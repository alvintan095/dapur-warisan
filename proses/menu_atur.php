<?php
/**
 * Isi atau kosongkan satu slot menu pribadi.
 * POST tanggal, waktu_makan, jenis_hidangan, resep_id (kosong = kosongkan slot), kembali.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/init.php';

$kembali = alamat_kembali('../menu.php');

require_login('../' . PAGE_LOGIN);
require_post($kembali);
require_csrf($kembali);

$userId = current_user_id();
$tanggal = post_string('tanggal');
$waktu = post_string('waktu_makan');
$jenis = post_string('jenis_hidangan') ?: 'Utama';
$resepId = post_string('resep_id') === '' ? null : post_int('resep_id', 1, PHP_INT_MAX);

$errors = [];
if (!tanggal_valid($tanggal)) {
    $errors[] = 'Tanggal menu tidak valid.';
}
if (!in_array($waktu, WAKTU_MAKAN, true)) {
    $errors[] = 'Waktu makan harus Sarapan, Makan Siang, atau Makan Malam.';
}
if (!in_array($jenis, JENIS_HIDANGAN, true)) {
    $errors[] = 'Jenis hidangan tidak dikenal.';
}
$resep = null;
try {
    if ($resepId === false || ($resepId !== null && !($resep = resep_terlihat($koneksi, $resepId, $userId)))) {
        $errors[] = 'Resep tidak ditemukan atau tidak lagi dibagikan kepada Anda.';
    }
    if ($errors) {
        gagal($errors, $kembali);
    }

    $koneksi->begin_transaction();
    eksekusi(
        $koneksi,
        'DELETE FROM menu_mingguan WHERE id_pengguna = ? AND tanggal = ? AND waktu_makan = ? AND jenis_hidangan = ?',
        'isss',
        [$userId, $tanggal, $waktu, $jenis]
    );
    if ($resep) {
        eksekusi(
            $koneksi,
            'INSERT INTO menu_mingguan (id_pengguna, id_resep, tanggal, waktu_makan, jenis_hidangan) VALUES (?, ?, ?, ?, ?)',
            'iisss',
            [$userId, $resepId, $tanggal, $waktu, $jenis]
        );
    }
    $koneksi->commit();
} catch (mysqli_sql_exception $e) {
    $koneksi->rollback();
    gagal_server($e, 'Simpan menu gagal', $kembali);
}

$slot = nama_hari($tanggal) . ', ' . $waktu . ($jenis === 'Utama' ? '' : ' · ' . HIDANGAN[$jenis]['label']);
berhasil($resep ? '"' . $resep['judul'] . '" ditambahkan ke menu ' . $slot . '.' : 'Menu ' . $slot . ' dikosongkan.', $kembali);
