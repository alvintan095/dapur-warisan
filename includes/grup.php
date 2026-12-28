<?php
/**
 * Grup pengguna: dibuat sendiri oleh pengguna (boleh lebih dari satu), anggota bergabung
 * lewat kode atau tautan undangan. Pembuat grup memiliki hak kelola atas grup tersebut
 * (kepemilikan data, bukan peran/aktor tersendiri).
 */
declare(strict_types=1);

const GRUP_NAMA_MAKS = 100;
const KODE_PANJANG = 8;
/* Tanpa karakter yang mudah tertukar: 0/O dan 1/I */
const KODE_KARAKTER = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

function buat_kode_undangan(mysqli $db): string
{
    $maks = strlen(KODE_KARAKTER) - 1;
    for ($percobaan = 0; $percobaan < 20; $percobaan++) {
        $kode = '';
        for ($i = 0; $i < KODE_PANJANG; $i++) {
            $kode .= KODE_KARAKTER[random_int(0, $maks)];
        }
        if (!query_satu($db, 'SELECT 1 FROM grup WHERE kode_undangan = ?', 's', [$kode])) {
            return $kode;
        }
    }
    throw new RuntimeException('Gagal membuat kode undangan unik.');
}

/** Rapikan kode yang diketik pengguna (huruf besar, tanpa spasi/tanda hubung). */
function normalisasi_kode(string $kode): string
{
    return substr((string) preg_replace('/[^A-Z0-9]/', '', strtoupper($kode)), 0, 20);
}

function validasi_nama_grup(string $nama): ?string
{
    if ($nama === '') {
        return 'Nama grup wajib diisi.';
    }
    if (mb_strlen($nama) > GRUP_NAMA_MAKS) {
        return 'Nama grup maksimal ' . GRUP_NAMA_MAKS . ' karakter.';
    }
    return null;
}

/** Grup yang diikuti pengguna beserta jumlah anggota & resep. */
function ambil_grup_saya(mysqli $db, int $userId): array
{
    $rows = query_semua(
        $db,
        'SELECT g.id_grup AS id, g.nama_grup AS nama, g.kode_undangan, g.id_pembuat AS pembuat_id, u.nama AS pembuat,
                (SELECT COUNT(*) FROM anggota_grup a WHERE a.id_grup = g.id_grup) AS jumlah_anggota,
                (SELECT COUNT(*) FROM resep_grup rg WHERE rg.id_grup = g.id_grup) AS jumlah_resep
         FROM grup g
         JOIN anggota_grup ga ON ga.id_grup = g.id_grup AND ga.id_pengguna = ?
         JOIN pengguna u ON u.id_pengguna = g.id_pembuat
         ORDER BY g.nama_grup, g.id_grup',
        'i',
        [$userId]
    );
    return array_map('format_grup', $rows);
}

/** Grup tertentu, hanya bila pengguna adalah anggotanya. */
function grup_untuk_anggota(mysqli $db, int $grupId, int $userId): ?array
{
    $row = query_satu(
        $db,
        'SELECT g.id_grup AS id, g.nama_grup AS nama, g.kode_undangan, g.id_pembuat AS pembuat_id, u.nama AS pembuat,
                (SELECT COUNT(*) FROM anggota_grup a WHERE a.id_grup = g.id_grup) AS jumlah_anggota,
                (SELECT COUNT(*) FROM resep_grup rg WHERE rg.id_grup = g.id_grup) AS jumlah_resep
         FROM grup g
         JOIN anggota_grup ga ON ga.id_grup = g.id_grup AND ga.id_pengguna = ?
         JOIN pengguna u ON u.id_pengguna = g.id_pembuat
         WHERE g.id_grup = ?',
        'ii',
        [$userId, $grupId]
    );
    return $row ? format_grup($row) : null;
}

function grup_dari_kode(mysqli $db, string $kode): ?array
{
    if ($kode === '') {
        return null;
    }
    $row = query_satu(
        $db,
        'SELECT g.id_grup AS id, g.nama_grup AS nama, g.kode_undangan, g.id_pembuat AS pembuat_id, u.nama AS pembuat,
                (SELECT COUNT(*) FROM anggota_grup a WHERE a.id_grup = g.id_grup) AS jumlah_anggota,
                (SELECT COUNT(*) FROM resep_grup rg WHERE rg.id_grup = g.id_grup) AS jumlah_resep
         FROM grup g JOIN pengguna u ON u.id_pengguna = g.id_pembuat
         WHERE g.kode_undangan = ?',
        's',
        [$kode]
    );
    return $row ? format_grup($row) : null;
}

function format_grup(array $r): array
{
    return [
        'id'             => (int) $r['id'],
        'nama'           => (string) $r['nama'],
        'kode'           => (string) $r['kode_undangan'],
        'pembuat_id'     => (int) $r['pembuat_id'],
        'pembuat'        => (string) $r['pembuat'],
        'jumlah_anggota' => (int) $r['jumlah_anggota'],
        'jumlah_resep'   => (int) $r['jumlah_resep'],
        'saya_pembuat'   => (int) $r['pembuat_id'] === current_user_id(),
    ];
}

function adalah_anggota(mysqli $db, int $grupId, int $userId): bool
{
    return (bool) query_satu($db, 'SELECT 1 FROM anggota_grup WHERE id_grup = ? AND id_pengguna = ?', 'ii', [$grupId, $userId]);
}

/** Anggota grup, pembuat ditampilkan paling atas. */
function ambil_anggota_grup(mysqli $db, int $grupId): array
{
    return query_semua(
        $db,
        'SELECT u.id_pengguna AS id, u.nama, u.email, UNIX_TIMESTAMP(ga.bergabung_pada) AS bergabung, (u.id_pengguna = g.id_pembuat) AS pembuat
         FROM anggota_grup ga
         JOIN pengguna u ON u.id_pengguna = ga.id_pengguna
         JOIN grup g ON g.id_grup = ga.id_grup
         WHERE ga.id_grup = ?
         ORDER BY pembuat DESC, ga.bergabung_pada, u.id_pengguna',
        'i',
        [$grupId]
    );
}

/**
 * Keluarkan pengguna dari grup (keluar sendiri atau dikeluarkan pembuat).
 * Resep miliknya berhenti dibagikan ke grup tersebut.
 */
function hapus_anggota_grup(mysqli $db, int $grupId, int $userId): void
{
    $db->begin_transaction();
    try {
        eksekusi(
            $db,
            'DELETE rg FROM resep_grup rg JOIN resep r ON r.id_resep = rg.id_resep WHERE rg.id_grup = ? AND r.id_pengguna = ?',
            'ii',
            [$grupId, $userId]
        );
        eksekusi($db, 'DELETE FROM anggota_grup WHERE id_grup = ? AND id_pengguna = ?', 'ii', [$grupId, $userId]);
        $db->commit();
    } catch (mysqli_sql_exception $e) {
        $db->rollback();
        throw $e;
    }
}

function tautan_undangan(string $kode): string
{
    return url_aplikasi(PAGE_GABUNG . '?kode=' . rawurlencode($kode));
}
