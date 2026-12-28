<?php
/**
 * Logika resep: validasi input, penyimpanan bahan, berbagi ke grup, dan pembacaan resep.
 *
 * Resep dimiliki perorangan. Pengguna dapat melihat resep miliknya sendiri dan resep
 * yang dibagikan ke grup yang ia ikuti; hanya pemilik yang dapat mengubah atau menghapus.
 */
declare(strict_types=1);

const JUDUL_MIN = 3;
const JUDUL_MAKS = 150;
const WAKTU_MASAK_MAKS = 1440; // menit (24 jam)
const PORSI_MAKS = 100;
const BARIS_MAKS = 100;        // jumlah bahan / langkah
const TEKS_MAKS_BYTE = 65535;  // batas kolom TEXT
const KELOMPOK_BAHAN = ['Sayur', 'Daging', 'Bumbu', 'Lainnya'];
const TINGKAT_KESULITAN = ['Mudah', 'Sedang', 'Sulit'];
const SATUAN = ['gram', 'kg', 'ml', 'liter', 'buah', 'siung', 'sdm', 'sdt', 'butir', 'batang', 'lembar', 'ikat', 'ekor', 'piring', 'cm', 'potong'];

const JUMLAH_MAKS = 999999.99; // batas kolom bahan_resep.jumlah DECIMAL(8,2)

/* Resep terlihat oleh pengguna: miliknya sendiri, atau dibagikan ke grup yang ia ikuti. Butuh 2 parameter id_pengguna. */
const SQL_RESEP_TERLIHAT = '(r.id_pengguna = ? OR EXISTS (
    SELECT 1 FROM resep_grup rg JOIN anggota_grup ga ON ga.id_grup = rg.id_grup
    WHERE rg.id_resep = r.id_resep AND ga.id_pengguna = ?))';

/**
 * Bahan dari formulir: bahan[0][nama], bahan[0][jumlah], bahan[0][satuan], bahan[0][kelompok]
 * @return list<array{nama: string, jumlah: float|null, satuan: string, kelompok: string}>
 */
function normalisasi_bahan(mixed $input): array
{
    $hasil = [];
    $teks = fn (mixed $v): string => is_string($v) ? satu_baris($v) : '';
    foreach (is_array($input) ? $input : [] as $item) {
        if (!is_array($item)) {
            continue;
        }
        $nama = $teks($item['nama'] ?? '');
        if ($nama === '') {
            continue;
        }
        $jumlah = str_replace(',', '.', $teks($item['jumlah'] ?? ''));
        $kelompok = $teks($item['kelompok'] ?? '');
        $hasil[] = [
            'nama'     => $nama,
            'jumlah'   => $jumlah === '' ? 0.0 : (is_numeric($jumlah) ? (float) $jumlah : null),
            'satuan'   => $teks($item['satuan'] ?? ''),
            'kelompok' => in_array($kelompok, KELOMPOK_BAHAN, true) ? $kelompok : 'Lainnya',
        ];
    }
    return $hasil;
}

/**
 * Baca & validasi field resep dari $_POST.
 * $judulTetap: diisi saat mengubah resep. Nama resep tidak dapat diubah (Revisi 2),
 * jadi `judul` dari $_POST diabaikan. Tanpa $judulTetap (resep baru), judul wajib unik per pemilik.
 * @return array{0: array<string, mixed>, 1: list<string>} [data bersih, daftar error]
 */
function ambil_input_resep(mysqli $db, int $userId, ?string $judulTetap = null): array
{
    $tingkat = post_string('tingkat_kesulitan');
    $d = [
        'judul'             => $judulTetap ?? satu_baris(post_string('judul')),
        'kategori_id'       => post_int('kategori_id', 1, PHP_INT_MAX),
        'waktu_masak'       => post_int('waktu_masak', 1, WAKTU_MASAK_MAKS),
        'porsi'             => post_int('porsi', 1, PORSI_MAKS),
        'deskripsi'         => post_string('deskripsi'),
        'tingkat_kesulitan' => $tingkat === '' ? 'Mudah' : $tingkat,
        'asal'              => satu_baris(post_string('asal')),
        'cerita'            => post_string('cerita'),
        'bahan'             => normalisasi_bahan($_POST['bahan'] ?? []),
        'langkah'           => normalisasi_baris($_POST['langkah'] ?? []),
        'grup'              => post_daftar_id('grup'),
    ];

    $e = [];
    if ($judulTetap === null) {
        if ($d['judul'] === '') {
            $e[] = 'Judul resep wajib diisi.';
        } elseif (mb_strlen($d['judul']) < JUDUL_MIN) {
            $e[] = 'Judul resep minimal ' . JUDUL_MIN . ' karakter.';
        } elseif (mb_strlen($d['judul']) > JUDUL_MAKS) {
            $e[] = 'Judul resep maksimal ' . JUDUL_MAKS . ' karakter.';
        } elseif (query_satu($db, 'SELECT 1 FROM resep WHERE id_pengguna = ? AND nama_resep = ?', 'is', [$userId, $d['judul']])) {
            $e[] = 'Resep dengan nama "' . $d['judul'] . '" sudah ada. Nama resep tidak dapat diubah setelah disimpan, jadi gunakan nama lain.';
        }
    }
    if ($d['kategori_id'] === false) {
        $e[] = 'Pilih kategori resep.';
    } elseif (!query_satu($db, 'SELECT 1 FROM kategori_resep WHERE id_kategori = ? AND id_pengguna = ?', 'ii', [$d['kategori_id'], $userId])) {
        $e[] = 'Kategori yang dipilih tidak tersedia.';
    }
    if ($d['waktu_masak'] === false) {
        $e[] = 'Waktu masak harus berupa angka 1–' . WAKTU_MASAK_MAKS . ' menit.';
    }
    if ($d['porsi'] === false) {
        $e[] = 'Porsi harus berupa angka 1–' . PORSI_MAKS . '.';
    }
    if (!in_array($d['tingkat_kesulitan'], TINGKAT_KESULITAN, true)) {
        $e[] = 'Tingkat kesulitan harus Mudah, Sedang, atau Sulit.';
    }
    if (mb_strlen($d['asal']) > 100) {
        $e[] = 'Asal resep maksimal 100 karakter.';
    }
    if (strlen($d['deskripsi']) > TEKS_MAKS_BYTE || strlen($d['cerita']) > TEKS_MAKS_BYTE) {
        $e[] = 'Deskripsi atau cerita resep terlalu panjang.';
    }

    if (!$d['bahan']) {
        $e[] = 'Tambahkan minimal satu bahan.';
    } elseif (count($d['bahan']) > BARIS_MAKS) {
        $e[] = 'Jumlah bahan maksimal ' . BARIS_MAKS . '.';
    }
    foreach ($d['bahan'] as $b) {
        if ($b['jumlah'] === null || $b['jumlah'] < 0 || $b['jumlah'] > JUMLAH_MAKS) {
            $e[] = 'Jumlah bahan "' . $b['nama'] . '" harus berupa angka 0 sampai ' . number_format(JUMLAH_MAKS, 2, ',', '.') . '.';
        }
        if (mb_strlen($b['nama']) > 100 || mb_strlen($b['satuan']) > 20) {
            $e[] = 'Nama bahan maksimal 100 karakter dan satuan maksimal 20 karakter ("' . mb_substr($b['nama'], 0, 30) . '").';
        }
    }

    if (!$d['langkah']) {
        $e[] = 'Tambahkan minimal satu langkah memasak.';
    } elseif (count($d['langkah']) > BARIS_MAKS) {
        $e[] = 'Langkah memasak maksimal ' . BARIS_MAKS . ' langkah.';
    }
    foreach ($d['langkah'] as $i => $instruksi) {
        if (strlen($instruksi) > TEKS_MAKS_BYTE) {
            $e[] = 'Langkah ke-' . ($i + 1) . ' terlalu panjang.';
        }
    }

    // Berbagi hanya ke grup yang diikuti pengguna
    if ($d['grup']) {
        $diikuti = array_map('intval', array_column(query_semua(
            $db,
            'SELECT id_grup FROM anggota_grup WHERE id_pengguna = ? AND id_grup IN (' . placeholder(count($d['grup'])) . ')',
            'i' . str_repeat('i', count($d['grup'])),
            array_merge([$userId], $d['grup'])
        ), 'id_grup'));
        if (count($diikuti) !== count($d['grup'])) {
            $e[] = 'Grup yang dipilih untuk berbagi tidak tersedia.';
        }
        $d['grup'] = $diikuti;
    }

    return [$d, array_values(array_unique($e))];
}

/** Data old input untuk mengisi ulang formulir setelah validasi gagal. */
function old_resep(array $d): array
{
    return [
        'judul'             => $d['judul'],
        'kategori_id'       => post_string('kategori_id'),
        'waktu_masak'       => post_string('waktu_masak'),
        'porsi'             => post_string('porsi'),
        'deskripsi'         => $d['deskripsi'],
        'tingkat_kesulitan' => $d['tingkat_kesulitan'],
        'asal'              => $d['asal'],
        'cerita'            => $d['cerita'],
        'bahan'             => array_map(fn ($b) => [
            'nama'     => $b['nama'],
            'jumlah'   => (float) ($b['jumlah'] ?? 0),
            'satuan'   => $b['satuan'],
            'kelompok' => $b['kelompok'],
        ], $d['bahan']),
        'langkah'           => $d['langkah'],
        'grup'              => $d['grup'],
    ];
}

/** Ganti seluruh bahan resep (dipanggil di dalam transaksi). */
function simpan_bahan(mysqli $db, int $resepId, array $bahan): void
{
    eksekusi($db, 'DELETE FROM bahan_resep WHERE id_resep = ?', 'i', [$resepId]);
    $stmt = $db->prepare('INSERT INTO bahan_resep (id_resep, urutan, nama_bahan, jumlah, satuan, kelompok) VALUES (?, ?, ?, ?, ?, ?)');
    foreach (array_values($bahan) as $i => $b) {
        $urutan = $i + 1;
        $stmt->bind_param('iisdss', $resepId, $urutan, $b['nama'], $b['jumlah'], $b['satuan'], $b['kelompok']);
        $stmt->execute();
    }
    $stmt->close();
}

/**
 * Ganti seluruh langkah resep (dipanggil di dalam transaksi). nomor_urut dimulai dari 1.
 * @param list<string> $langkah
 */
function simpan_langkah(mysqli $db, int $resepId, array $langkah): void
{
    eksekusi($db, 'DELETE FROM langkah_resep WHERE id_resep = ?', 'i', [$resepId]);
    $stmt = $db->prepare('INSERT INTO langkah_resep (id_resep, nomor_urut, instruksi) VALUES (?, ?, ?)');
    foreach (array_values($langkah) as $i => $instruksi) {
        $nomor = $i + 1;
        $stmt->bind_param('iis', $resepId, $nomor, $instruksi);
        $stmt->execute();
    }
    $stmt->close();
}

/**
 * Atur grup tempat resep dibagikan (dipanggil di dalam transaksi).
 * @param list<int> $grupIds
 */
function simpan_bagikan_grup(mysqli $db, int $resepId, array $grupIds): void
{
    eksekusi($db, 'DELETE FROM resep_grup WHERE id_resep = ?', 'i', [$resepId]);
    foreach ($grupIds as $grupId) {
        eksekusi($db, 'INSERT INTO resep_grup (id_resep, id_grup) VALUES (?, ?)', 'ii', [$resepId, $grupId]);
    }
}

/** @return list<int> */
function grup_resep(mysqli $db, int $resepId): array
{
    return array_map('intval', array_column(
        query_semua($db, 'SELECT id_grup FROM resep_grup WHERE id_resep = ?', 'i', [$resepId]),
        'id_grup'
    ));
}

function url_foto(?string $foto): string
{
    if ($foto === null || $foto === '') {
        return FOTO_DEFAULT;
    }
    return preg_match('#^https?://#i', $foto) ? $foto : FOTO_RESEP_URL . rawurlencode(basename($foto));
}

/** Resep milik pengguna (untuk ubah/hapus). */
function resep_milik(mysqli $db, int $resepId, int $userId): ?array
{
    return query_satu($db, 'SELECT id_resep AS id, nama_resep AS judul, foto FROM resep WHERE id_resep = ? AND id_pengguna = ?', 'ii', [$resepId, $userId]);
}

/** Resep yang boleh dilihat pengguna (miliknya atau dibagikan ke grupnya). */
function resep_terlihat(mysqli $db, int $resepId, int $userId): ?array
{
    return ambil_resep($db, $userId, ['id' => $resepId])[0] ?? null;
}

/**
 * Resep yang terlihat oleh pengguna, urut dari yang paling lama.
 * Opsi: 'id' => int (satu resep), 'grup' => int (hanya yang dibagikan ke grup itu), 'favorit' => true.
 * @return list<array<string, mixed>>
 */
function ambil_resep(mysqli $db, int $userId, array $opsi = []): array
{
    /* favorit: resep milik sendiri -> kolom resep.favorit; resep orang lain -> tabel favorit_resep */
    $sqlFavorit = '((r.id_pengguna = ? AND r.favorit = TRUE) OR f.id_pengguna IS NOT NULL)';
    $where = [SQL_RESEP_TERLIHAT];
    $types = 'iiii';
    $params = [$userId, $userId, $userId, $userId]; // SELECT favorit, LEFT JOIN favorit_resep, 2 × SQL_RESEP_TERLIHAT
    if (isset($opsi['id'])) {
        $where[] = 'r.id_resep = ?';
        $types .= 'i';
        $params[] = (int) $opsi['id'];
    }
    if (isset($opsi['grup'])) {
        $where[] = 'EXISTS (SELECT 1 FROM resep_grup rg2 WHERE rg2.id_resep = r.id_resep AND rg2.id_grup = ?)';
        $types .= 'i';
        $params[] = (int) $opsi['grup'];
    }
    if (!empty($opsi['favorit'])) {
        $where[] = $sqlFavorit;
        $types .= 'i';
        $params[] = $userId;
    }

    $rows = query_semua(
        $db,
        'SELECT r.id_resep, r.id_pengguna, c.nama_kategori, r.id_kategori, r.nama_resep, r.deskripsi, r.waktu_menit, r.porsi,
                r.tingkat_kesulitan, r.asal, r.cerita, r.foto, u.nama AS pemilik, ' . $sqlFavorit . ' AS favorit
         FROM resep r
         JOIN kategori_resep c ON c.id_kategori = r.id_kategori
         JOIN pengguna u ON u.id_pengguna = r.id_pengguna
         LEFT JOIN favorit_resep f ON f.id_resep = r.id_resep AND f.id_pengguna = ?
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY r.id_resep',
        $types,
        $params
    );
    if (!$rows) {
        return [];
    }

    $ids = array_map(fn ($r) => (int) $r['id_resep'], $rows);
    $in = placeholder(count($ids));
    $tipeIn = str_repeat('i', count($ids));

    $bahan = [];
    foreach (query_semua(
        $db,
        "SELECT id_resep, nama_bahan, jumlah, satuan, kelompok FROM bahan_resep
         WHERE id_resep IN ($in) ORDER BY id_resep, urutan, id_bahan",
        $tipeIn,
        $ids
    ) as $b) {
        $bahan[(int) $b['id_resep']][] = [
            'nama'     => (string) $b['nama_bahan'],
            'jumlah'   => (float) $b['jumlah'],
            'satuan'   => (string) $b['satuan'],
            'kelompok' => (string) $b['kelompok'],
        ];
    }

    $langkah = [];
    foreach (query_semua(
        $db,
        "SELECT id_resep, instruksi FROM langkah_resep WHERE id_resep IN ($in) ORDER BY id_resep, nomor_urut",
        $tipeIn,
        $ids
    ) as $l) {
        $langkah[(int) $l['id_resep']][] = (string) $l['instruksi'];
    }

    $grup = [];
    foreach (query_semua(
        $db,
        "SELECT rg.id_resep, g.id_grup, g.nama_grup FROM resep_grup rg JOIN grup g ON g.id_grup = rg.id_grup
         WHERE rg.id_resep IN ($in) ORDER BY g.nama_grup",
        $tipeIn,
        $ids
    ) as $g) {
        $grup[(int) $g['id_resep']][(int) $g['id_grup']] = (string) $g['nama_grup'];
    }

    return array_map(fn ($r) => [
        'id'          => (int) $r['id_resep'],
        'judul'       => (string) $r['nama_resep'],
        'deskripsi'   => (string) $r['deskripsi'],
        'kategori'    => (string) $r['nama_kategori'],
        'kategori_id' => (int) $r['id_kategori'],
        'kesulitan'   => (string) $r['tingkat_kesulitan'],
        'waktu'       => (int) $r['waktu_menit'],
        'porsi'       => (int) $r['porsi'],
        'asal'        => (string) ($r['asal'] ?: $r['pemilik']),
        'asal_asli'   => (string) $r['asal'],
        'cerita'      => (string) $r['cerita'],
        'foto'        => url_foto($r['foto']),
        'favorit'     => (bool) $r['favorit'],
        'pemilik_id'  => (int) $r['id_pengguna'],
        'pemilik'     => (string) $r['pemilik'],
        'milik_saya'  => (int) $r['id_pengguna'] === $userId,
        'grup'        => $grup[(int) $r['id_resep']] ?? [],
        'bahan'       => $bahan[(int) $r['id_resep']] ?? [],
        'langkah'     => $langkah[(int) $r['id_resep']] ?? [],
    ], $rows);
}

/** Lencana "Resep Warisan" untuk resep dari nenek/kakek. */
function resep_warisan(array $r): bool
{
    return (bool) preg_match('/^(nenek|kakek|mbah|eyang|oma|opa)/i', $r['asal']);
}
