<?php
/**
 * Daftar belanja otomatis dari menu mingguan pengguna, lengkap dengan perkiraan biaya
 * berdasarkan harga pasar per satuan dasar (Rp per kg / liter / butir / ikat / lembar / buah).
 *  - each : berat/volume (gram atau ml) untuk 1 satuan resep, mis. 1 siung bawang merah ≈ 5 gram
 *  - min  : pembelian minimum / ukuran kemasan dalam satuan dasar (dibulatkan ke atas)
 */
declare(strict_types=1);

const KELOMPOK_BELANJA = ['Sayur', 'Daging', 'Bumbu', 'Lainnya'];
const HARGA_PER_BARANG = ['Daging' => 45000, 'Sayur' => 8000, 'Bumbu' => 3000, 'Lainnya' => 12000, 'Tambahan' => 5000];
const SUMBER_HARGA = 'Acuan harga eceran rata-rata pasar tradisional 2025 (Panel Harga Pangan Bapanas & PIHPS Bank Indonesia)';
const JUMLAH_SATUAN = ['gram' => 1, 'kg' => 1000, 'ml' => 1, 'liter' => 1000, 'sdm' => 15, 'sdt' => 5];
const HARGA_PASAR = [
    /* Daging */
    ['keys' => ['daging sapi', 'daging cincang', 'daging giling'], 'price' => 135000, 'per' => 'kg'],
    ['keys' => ['tulang sumsum', 'tulang sapi'], 'price' => 65000, 'per' => 'kg'],
    ['keys' => ['bakso'], 'price' => 80000, 'per' => 'kg', 'each' => ['buah' => 15]],
    ['keys' => ['ayam kampung'], 'price' => 85000, 'per' => 'kg', 'each' => ['ekor' => 1000, 'potong' => 120]],
    ['keys' => ['dada ayam', 'fillet ayam'], 'price' => 55000, 'per' => 'kg'],
    ['keys' => ['ayam'], 'price' => 38000, 'per' => 'kg', 'each' => ['ekor' => 1200, 'potong' => 100]],
    /* Sayur & buah */
    ['keys' => ['bawang merah'], 'price' => 40000, 'per' => 'kg', 'each' => ['siung' => 5, 'buah' => 5], 'min' => 0.1],
    ['keys' => ['bawang putih'], 'price' => 38000, 'per' => 'kg', 'each' => ['siung' => 4, 'buah' => 4], 'min' => 0.1],
    ['keys' => ['bawang bombay'], 'price' => 30000, 'per' => 'kg', 'each' => ['buah' => 150]],
    ['keys' => ['cabai rawit'], 'price' => 50000, 'per' => 'kg', 'each' => ['buah' => 2], 'min' => 0.1],
    ['keys' => ['cabai merah keriting'], 'price' => 42000, 'per' => 'kg', 'each' => ['buah' => 5], 'min' => 0.1],
    ['keys' => ['cabai'], 'price' => 40000, 'per' => 'kg', 'each' => ['buah' => 10], 'min' => 0.1],
    ['keys' => ['daun bawang'], 'price' => 25000, 'per' => 'kg', 'each' => ['batang' => 15, 'ikat' => 100], 'min' => 0.1],
    ['keys' => ['daun seledri', 'seledri'], 'price' => 40000, 'per' => 'kg', 'each' => ['batang' => 8, 'ikat' => 50], 'min' => 0.05],
    ['keys' => ['kangkung'], 'price' => 4000, 'per' => 'ikat', 'each' => 250],
    ['keys' => ['sawi'], 'price' => 5000, 'per' => 'ikat', 'each' => 250],
    ['keys' => ['tauge'], 'price' => 12000, 'per' => 'kg', 'min' => 0.25],
    ['keys' => ['kol', 'kubis'], 'price' => 10000, 'per' => 'kg', 'each' => ['buah' => 1000]],
    ['keys' => ['wortel'], 'price' => 14000, 'per' => 'kg', 'each' => ['buah' => 100]],
    ['keys' => ['kentang'], 'price' => 18000, 'per' => 'kg', 'each' => ['buah' => 150]],
    ['keys' => ['buncis'], 'price' => 16000, 'per' => 'kg', 'min' => 0.25],
    ['keys' => ['ubi'], 'price' => 12000, 'per' => 'kg', 'each' => ['buah' => 200]],
    ['keys' => ['pisang'], 'price' => 2000, 'per' => 'buah', 'each' => 120],
    ['keys' => ['jeruk limau', 'jeruk nipis'], 'price' => 25000, 'per' => 'kg', 'each' => ['buah' => 25], 'min' => 0.1],
    ['keys' => ['jeruk'], 'price' => 28000, 'per' => 'kg', 'each' => ['buah' => 120]],
    /* Bumbu */
    ['keys' => ['kunyit'], 'price' => 20000, 'per' => 'kg', 'each' => ['cm' => 5], 'min' => 0.1],
    ['keys' => ['lengkuas'], 'price' => 18000, 'per' => 'kg', 'each' => ['cm' => 5, 'batang' => 50], 'min' => 0.1],
    ['keys' => ['jahe'], 'price' => 30000, 'per' => 'kg', 'each' => ['cm' => 5], 'min' => 0.1],
    ['keys' => ['serai', 'sereh'], 'price' => 15000, 'per' => 'kg', 'each' => ['batang' => 25], 'min' => 0.1],
    ['keys' => ['kemiri'], 'price' => 55000, 'per' => 'kg', 'each' => ['butir' => 3], 'min' => 0.1],
    ['keys' => ['ketumbar'], 'price' => 133000, 'per' => 'kg', 'each' => ['sdm' => 6, 'sdt' => 2], 'min' => 0.015],
    ['keys' => ['bumbu kari', 'kari'], 'price' => 150000, 'per' => 'kg', 'each' => ['sdm' => 6, 'sdt' => 2], 'min' => 0.02],
    ['keys' => ['daun salam'], 'price' => 200, 'per' => 'lembar', 'min' => 10],
    ['keys' => ['daun pandan', 'pandan'], 'price' => 400, 'per' => 'lembar', 'min' => 5],
    ['keys' => ['daun jeruk'], 'price' => 150, 'per' => 'lembar', 'min' => 10],
    ['keys' => ['gula aren cair'], 'price' => 60000, 'per' => 'liter', 'min' => 0.25],
    ['keys' => ['gula merah', 'gula aren', 'gula jawa'], 'price' => 30000, 'per' => 'kg', 'min' => 0.25],
    ['keys' => ['gula'], 'price' => 18000, 'per' => 'kg', 'each' => ['sdm' => 12, 'sdt' => 4], 'min' => 0.25],
    ['keys' => ['garam'], 'price' => 10000, 'per' => 'kg', 'each' => ['sdm' => 15, 'sdt' => 5], 'min' => 0.25],
    ['keys' => ['kecap'], 'price' => 45000, 'per' => 'liter', 'min' => 0.22],
    ['keys' => ['saus tiram'], 'price' => 70000, 'per' => 'liter', 'min' => 0.133],
    ['keys' => ['terasi'], 'price' => 80000, 'per' => 'kg', 'min' => 0.025],
    /* Bahan pokok & lainnya */
    ['keys' => ['tepung beras'], 'price' => 14000, 'per' => 'kg', 'each' => ['sdm' => 8, 'sdt' => 3], 'min' => 0.5],
    ['keys' => ['tepung terigu', 'terigu'], 'price' => 12500, 'per' => 'kg', 'each' => ['sdm' => 8, 'sdt' => 3], 'min' => 0.25],
    ['keys' => ['beras'], 'price' => 14000, 'per' => 'kg', 'min' => 1],
    ['keys' => ['nasi'], 'price' => 14000, 'per' => 'kg', 'each' => ['piring' => 100], 'min' => 1],
    ['keys' => ['telur'], 'price' => 29000, 'per' => 'kg', 'each' => ['butir' => 62, 'buah' => 62]],
    ['keys' => ['tempe'], 'price' => 16000, 'per' => 'kg', 'each' => ['potong' => 50, 'buah' => 300], 'min' => 0.3],
    ['keys' => ['tahu'], 'price' => 20000, 'per' => 'kg', 'each' => ['buah' => 50, 'potong' => 50]],
    ['keys' => ['santan'], 'price' => 25000, 'per' => 'liter', 'min' => 0.25],
    ['keys' => ['susu'], 'price' => 20000, 'per' => 'liter', 'min' => 1],
    ['keys' => ['mentega', 'margarin'], 'price' => 50000, 'per' => 'kg', 'each' => ['sdm' => 13, 'sdt' => 5], 'min' => 0.2],
    ['keys' => ['minyak'], 'price' => 18000, 'per' => 'liter', 'min' => 1],
    ['keys' => ['soun'], 'price' => 40000, 'per' => 'kg', 'min' => 0.1],
    ['keys' => ['bihun'], 'price' => 35000, 'per' => 'kg', 'min' => 0.175],
    ['keys' => ['mie', 'mi'], 'price' => 40000, 'per' => 'kg', 'min' => 0.2],
    ['keys' => ['kulit lumpia'], 'price' => 600, 'per' => 'lembar', 'min' => 20],
    ['keys' => ['kacang tanah'], 'price' => 35000, 'per' => 'kg', 'min' => 0.25],
    ['keys' => ['kopi'], 'price' => 91000, 'per' => 'kg', 'each' => ['sdm' => 7, 'sdt' => 2.5], 'min' => 0.165],
    ['keys' => ['teh'], 'price' => 125000, 'per' => 'kg', 'each' => ['sdm' => 4, 'sdt' => 1.5], 'min' => 0.04],
    ['keys' => ['es batu'], 'price' => 2000, 'per' => 'kg', 'min' => 1],
    ['keys' => ['air'], 'price' => 300, 'per' => 'liter'],
];

/** Cari harga pasar yang paling cocok: kata kunci yang muncul paling awal, lalu yang paling panjang. */
function harga_pasar(string $nama): ?array
{
    $teks = mb_strtolower($nama);
    $terbaik = null;
    foreach (HARGA_PASAR as $harga) {
        foreach ($harga['keys'] as $kunci) {
            if (!preg_match('/(^|[^a-z])' . preg_quote($kunci, '/') . '(?![a-z])/u', $teks, $m, PREG_OFFSET_CAPTURE)) {
                continue;
            }
            $posisi = $m[0][1] + strlen($m[1][0]);
            $panjang = strlen($kunci);
            if (!$terbaik || $posisi < $terbaik['pos'] || ($posisi === $terbaik['pos'] && $panjang > $terbaik['len'])) {
                $terbaik = ['harga' => $harga, 'pos' => $posisi, 'len' => $panjang];
            }
        }
    }
    return $terbaik['harga'] ?? null;
}

function jumlah_per_satuan(array $harga, string $satuan): float
{
    $each = $harga['each'] ?? null;
    if (is_array($each) && isset($each[$satuan])) {
        return (float) $each[$satuan];
    }
    if (isset(JUMLAH_SATUAN[$satuan])) {
        return (float) JUMLAH_SATUAN[$satuan];
    }
    return is_numeric($each) ? (float) $each : 10.0;
}

/** @return array{biaya: int, estimasi: bool} */
function biaya_barang(string $nama, float $jumlah, string $satuan, string $kelompok): array
{
    $harga = harga_pasar($nama);
    if (!$harga) {
        $kali = $kelompok === 'Tambahan' ? max(1, (int) ceil($jumlah ?: 1)) : 1;
        return ['biaya' => (HARGA_PER_BARANG[$kelompok] ?? 5000) * $kali, 'estimasi' => true];
    }
    $each = $harga['each'] ?? null;
    if ($satuan === '' || $satuan === 'kemasan') {
        $perlu = ($jumlah ?: 1) * ($harga['min'] ?? 1);
    } elseif ($satuan === $harga['per']) {
        $perlu = $jumlah;
    } elseif ($harga['per'] === 'kg' || $harga['per'] === 'liter') {
        $perlu = ($jumlah * jumlah_per_satuan($harga, $satuan)) / 1000;
    } else {
        $perlu = ($jumlah * jumlah_per_satuan($harga, $satuan)) / (is_numeric($each) ? (float) $each : 1);
    }
    if (!empty($harga['min'])) {
        $perlu = ceil($perlu / $harga['min'] - 1e-9) * $harga['min'];
    }
    $biaya = (int) (round(($perlu * $harga['price']) / 100) * 100);
    return ['biaya' => $perlu > 0 ? max(100, $biaya) : 0, 'estimasi' => false];
}

/**
 * Bahan dari semua resep di menu minggu ini (hanya resep yang masih terlihat), bahan sama digabung.
 * @return list<array{kunci: string, nama: string, jumlah: float, satuan: string, kelompok: string, untuk: list<string>, biaya: int, estimasi: bool}>
 */
function daftar_belanja(mysqli $db, int $userId, string $senin): array
{
    $resepIds = [];
    foreach (ambil_menu($db, $userId, $senin) as $waktu) {
        foreach ($waktu as $jenis) {
            foreach ($jenis as $resepId) {
                $resepIds[] = $resepId;
            }
        }
    }
    if (!$resepIds) {
        return [];
    }
    $resepPerId = [];
    foreach (ambil_resep($db, $userId) as $r) {
        $resepPerId[$r['id']] = $r;
    }

    $gabung = [];
    foreach ($resepIds as $resepId) {
        $resep = $resepPerId[$resepId] ?? null;
        if (!$resep) {
            continue;
        }
        foreach ($resep['bahan'] as $b) {
            $kunci = mb_strtolower($b['nama']) . '|' . $b['satuan'];
            if (isset($gabung[$kunci])) {
                $gabung[$kunci]['jumlah'] += $b['jumlah'];
                if (!in_array($resep['judul'], $gabung[$kunci]['untuk'], true)) {
                    $gabung[$kunci]['untuk'][] = $resep['judul'];
                }
            } else {
                $gabung[$kunci] = [
                    'kunci'    => $kunci,
                    'nama'     => $b['nama'],
                    'jumlah'   => $b['jumlah'],
                    'satuan'   => $b['satuan'],
                    'kelompok' => in_array($b['kelompok'], KELOMPOK_BELANJA, true) ? $b['kelompok'] : 'Lainnya',
                    'untuk'    => [$resep['judul']],
                ];
            }
        }
    }
    foreach ($gabung as &$barang) {
        $barang += biaya_barang($barang['nama'], $barang['jumlah'], $barang['satuan'], $barang['kelompok']);
    }
    unset($barang);
    return array_values($gabung);
}
