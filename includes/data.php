<?php
/**
 * Data umum: kategori, menu mingguan, aktivitas grup, serta format tampilan (tanggal, avatar, angka).
 */
declare(strict_types=1);

const NAMA_HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const NAMA_BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const NAMA_BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const WAKTU_MAKAN = ['Sarapan', 'Makan Siang', 'Makan Malam'];
const IKON_WAKTU_MAKAN = ['Sarapan' => 'coffee', 'Makan Siang' => 'sun', 'Makan Malam' => 'moon'];
const JENIS_HIDANGAN = ['Utama', 'Camilan', 'Minuman', 'Penutup'];
/* Satu waktu makan dapat berisi beberapa hidangan. `kategori` dipakai untuk menyarankan resep. */
const HIDANGAN = [
    'Utama'   => ['label' => 'Menu Utama', 'ikon' => 'utensils', 'kategori' => ['Sarapan', 'Makan Siang', 'Makan Malam', 'Hari Raya']],
    'Camilan' => ['label' => 'Camilan', 'ikon' => 'cookie', 'kategori' => ['Camilan']],
    'Minuman' => ['label' => 'Minuman', 'ikon' => 'cup-soda', 'kategori' => ['Minuman']],
    'Penutup' => ['label' => 'Penutup', 'ikon' => 'ice-cream-cone', 'kategori' => ['Penutup', 'Hidangan Penutup', 'Camilan']],
];
const WARNA_AVATAR = ['#D9531E', '#6B8E4E', '#B8430F', '#A07A1F', '#5A6F8E'];

/* =========================================================
   Tanggal
   ========================================================= */
/** Tanggal Senin (Y-m-d) dari minggu yang memuat $tanggal. */
function senin_dari(string $tanggal = 'today'): string
{
    $d = new DateTimeImmutable($tanggal);
    return $d->modify('-' . ((int) $d->format('N') - 1) . ' days')->format('Y-m-d');
}

function tanggal_valid(string $tanggal): bool
{
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $tanggal);
    return $d !== false && $d->format('Y-m-d') === $tanggal;
}

function nama_hari(string $tanggal): string
{
    return NAMA_HARI[(int) (new DateTimeImmutable($tanggal))->format('N') - 1];
}

/** "12 Mei" atau "12 Mei 2025". */
function tanggal_pendek(string $tanggal, bool $denganTahun = false): string
{
    $d = new DateTimeImmutable($tanggal);
    return $d->format('j') . ' ' . NAMA_BULAN_PENDEK[(int) $d->format('n') - 1] . ($denganTahun ? ' ' . $d->format('Y') : '');
}

function tanggal_panjang(string $tanggal): string
{
    $d = new DateTimeImmutable($tanggal);
    return $d->format('j') . ' ' . NAMA_BULAN[(int) $d->format('n') - 1];
}

function waktu_lalu(int $timestamp): string
{
    $menit = (int) round((time() - $timestamp) / 60);
    if ($menit < 1) {
        return 'Baru saja';
    }
    if ($menit < 60) {
        return $menit . ' menit lalu';
    }
    $jam = (int) round($menit / 60);
    if ($jam < 24) {
        return $jam . ' jam lalu';
    }
    $hari = (int) round($jam / 24);
    return $hari === 1 ? 'Kemarin' : $hari . ' hari lalu';
}

/* =========================================================
   Format tampilan
   ========================================================= */
function format_waktu(int $menit): string
{
    if ($menit < 60) {
        return $menit . ' mnt';
    }
    $sisa = $menit % 60;
    return intdiv($menit, 60) . ' jam' . ($sisa ? ' ' . $sisa . ' mnt' : '');
}

function format_jumlah(float $n): string
{
    if (abs($n - round($n)) < 0.001) {
        return (string) (int) round($n);
    }
    return str_replace('.', ',', number_format($n, $n < 10 ? 1 : 0, '.', ''));
}

function format_rupiah(int $n): string
{
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function inisial(string $nama): string
{
    $hasil = '';
    foreach (array_slice(array_filter(explode(' ', $nama)), 0, 2) as $kata) {
        $hasil .= mb_strtoupper(mb_substr($kata, 0, 1));
    }
    return $hasil !== '' ? $hasil : '?';
}

function warna_avatar(string $nama): string
{
    $jumlah = 0;
    foreach (mb_str_split($nama) as $huruf) {
        $jumlah += mb_ord($huruf);
    }
    return WARNA_AVATAR[$jumlah % count(WARNA_AVATAR)];
}

/** <span class="avatar ...">BS</span> */
function avatar(string $nama, string $kelas = ''): string
{
    return '<span class="avatar ' . e($kelas) . '" style="background:' . e(warna_avatar($nama)) . '">' . e(inisial($nama)) . '</span>';
}

/* =========================================================
   Kategori (milik tiap pengguna)
   ========================================================= */
/** @return list<array{id: int, nama: string}> */
function ambil_kategori(mysqli $db, int $userId): array
{
    $rows = query_semua($db, 'SELECT id_kategori AS id, nama_kategori AS nama FROM kategori_resep WHERE id_pengguna = ? ORDER BY urutan, id_kategori', 'i', [$userId]);
    return array_map(fn ($r) => ['id' => (int) $r['id'], 'nama' => (string) $r['nama']], $rows);
}

function buat_kategori_bawaan(mysqli $db, int $userId): void
{
    foreach (KATEGORI_DEFAULT as $i => $kategori) {
        eksekusi($db, 'INSERT INTO kategori_resep (id_pengguna, nama_kategori, urutan) VALUES (?, ?, ?)', 'isi', [$userId, $kategori, $i + 1]);
    }
}

/* =========================================================
   Menu mingguan (pribadi per pengguna)
   ========================================================= */
/**
 * Menu satu minggu: [tanggal][waktu_makan][jenis_hidangan] => resep_id
 * @return array<string, array<string, array<string, int>>>
 */
function ambil_menu(mysqli $db, int $userId, string $senin): array
{
    $rows = query_semua(
        $db,
        'SELECT tanggal, waktu_makan, jenis_hidangan, id_resep FROM menu_mingguan
         WHERE id_pengguna = ? AND tanggal BETWEEN ? AND DATE_ADD(?, INTERVAL 6 DAY)',
        'iss',
        [$userId, $senin, $senin]
    );
    $menu = [];
    foreach ($rows as $r) {
        $menu[$r['tanggal']][$r['waktu_makan']][$r['jenis_hidangan']] = (int) $r['id_resep'];
    }
    return $menu;
}

/* =========================================================
   Aktivitas (dicatat per grup)
   ========================================================= */
/** Catat aktivitas grup. Tidak fatal bila gagal. */
function catat_aktivitas(mysqli $db, int $grupId, string $aksi, string $objek): void
{
    try {
        eksekusi(
            $db,
            'INSERT INTO aktivitas_grup (id_grup, id_pengguna, nama_pelaku, aksi, objek) VALUES (?, ?, ?, ?, ?)',
            'iisss',
            [$grupId, current_user_id(), current_user_nama(), mb_substr($aksi, 0, 50), mb_substr($objek, 0, 150)]
        );
    } catch (mysqli_sql_exception $e) {
        error_log('[Dapur Warisan] Gagal mencatat aktivitas: ' . $e->getMessage());
    }
}

/** @param list<int> $grupIds */
function catat_aktivitas_banyak(mysqli $db, array $grupIds, string $aksi, string $objek): void
{
    foreach ($grupIds as $grupId) {
        catat_aktivitas($db, (int) $grupId, $aksi, $objek);
    }
}

/** @return list<array{nama_pelaku: string, aksi: string, objek: string, waktu: int}> */
function ambil_aktivitas(mysqli $db, int $grupId, int $batas = 12): array
{
    $rows = query_semua(
        $db,
        'SELECT nama_pelaku, aksi, objek, UNIX_TIMESTAMP(dibuat_pada) AS waktu FROM aktivitas_grup
         WHERE id_grup = ? ORDER BY dibuat_pada DESC, id_aktivitas DESC LIMIT ?',
        'ii',
        [$grupId, $batas]
    );
    return array_map(fn ($r) => [
        'nama_pelaku' => (string) $r['nama_pelaku'],
        'aksi'        => (string) $r['aksi'],
        'objek'       => (string) $r['objek'],
        'waktu'       => (int) $r['waktu'],
    ], $rows);
}
