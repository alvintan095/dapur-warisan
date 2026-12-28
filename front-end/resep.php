<?php
/**
 * Koleksi Resep: resep milik sendiri + resep yang dibagikan ke grup yang diikuti.
 * Filter (GET): q, kategori, sumber (semua | saya | <id grup>), waktu, asal, urut.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$userId = current_user_id();
$semua = ambil_resep($koneksi, $userId);
$kategoriSaya = ambil_kategori($koneksi, $userId);
$grupSaya = ambil_grup_saya($koneksi, $userId);

$f = [
    'q'        => get_string('q'),
    'kategori' => get_string('kategori'),
    'sumber'   => get_string('sumber') ?: 'semua',
    'waktu'    => get_int('waktu', 15, 300) ?: 300,
    'asal'     => get_string('asal'),
    'urut'     => in_array(get_string('urut'), ['Terbaru', 'Favorit', 'Waktu masak'], true) ? get_string('urut') : 'Terbaru',
];
$namaKategori = array_column($kategoriSaya, 'nama');
if ($f['kategori'] !== '' && !in_array($f['kategori'], $namaKategori, true)) {
    $f['kategori'] = '';
}
$daftarAsal = array_values(array_unique(array_column($semua, 'asal')));
sort($daftarAsal);

/* Filter sumber diterapkan dulu agar jumlah per kategori sesuai */
$sumber = array_values(array_filter($semua, function ($r) use ($f) {
    if ($f['sumber'] === 'saya') {
        return $r['milik_saya'];
    }
    if (ctype_digit($f['sumber'])) {
        return isset($r['grup'][(int) $f['sumber']]);
    }
    return true;
}));
$q = mb_strtolower($f['q']);
$hasil = array_values(array_filter($sumber, function ($r) use ($f, $q) {
    $cocokTeks = $q === '' || str_contains(mb_strtolower($r['judul']), $q)
        || (bool) array_filter($r['bahan'], fn ($b) => str_contains(mb_strtolower($b['nama']), $q));
    return $cocokTeks
        && ($f['kategori'] === '' || $r['kategori'] === $f['kategori'])
        && ($f['asal'] === '' || $r['asal'] === $f['asal'])
        && $r['waktu'] <= $f['waktu'];
}));
if ($f['urut'] === 'Favorit') {
    usort($hasil, fn ($a, $b) => [$b['favorit'], $b['id']] <=> [$a['favorit'], $a['id']]);
} elseif ($f['urut'] === 'Waktu masak') {
    usort($hasil, fn ($a, $b) => [$a['waktu'], $a['id']] <=> [$b['waktu'], $b['id']]);
} else {
    $hasil = array_reverse($hasil);
}

$jumlahMilik = count(array_filter($semua, fn ($r) => $r['milik_saya']));
$filterLanjutan = $f['waktu'] < 300 || $f['asal'] !== '';

/** URL halaman ini dengan sebagian filter diganti. */
function url_filter(array $f, array $ganti): string
{
    $q = array_filter(array_merge($f, $ganti), fn ($v) => $v !== '' && $v !== null);
    unset($q['urut'], $q['waktu']);
    if (($ganti['urut'] ?? $f['urut']) !== 'Terbaru') {
        $q['urut'] = $ganti['urut'] ?? $f['urut'];
    }
    if (($ganti['waktu'] ?? $f['waktu']) < 300) {
        $q['waktu'] = $ganti['waktu'] ?? $f['waktu'];
    }
    if (($q['sumber'] ?? '') === 'semua') {
        unset($q['sumber']);
    }
    return 'resep.php' . ($q ? '?' . http_build_query($q) : '');
}

tampil_awal('Koleksi Resep', 'resep');
?>
        <section class="page" data-page="resep">
          <h1 class="title">Koleksi Resep</h1>
          <p class="muted"><?= count($semua) ?> resep dapat Anda lihat · <?= $jumlahMilik ?> milik Anda, <?= count($semua) - $jumlahMilik ?> dibagikan dari grup</p>

          <form method="get" action="resep.php" id="filter-form">
            <?php if ($f['kategori'] !== ''): ?><input type="hidden" name="kategori" value="<?= e($f['kategori']) ?>" /><?php endif; ?>
            <div class="toolbar">
              <div class="search-box">
                <i data-lucide="search"></i>
                <input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Cari resep atau bahan, mis. santan…" aria-label="Cari resep" />
              </div>
              <button type="button" class="btn <?= $filterLanjutan ? 'btn-primary' : 'btn-secondary' ?>" id="filter-toggle" aria-expanded="<?= $filterLanjutan ? 'true' : 'false' ?>"><i data-lucide="sliders-horizontal"></i><span class="hide-mobile">Filter</span></button>
              <select name="urut" class="hide-mobile sort-select" aria-label="Urutkan" data-auto-submit>
                <?php foreach (['Terbaru', 'Favorit', 'Waktu masak'] as $u): ?>
                  <option<?= $u === $f['urut'] ? ' selected' : '' ?>><?= $u ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="panel filters" id="filters"<?= $filterLanjutan ? '' : ' hidden' ?>>
              <label class="field">
                <span id="max-time-label">Waktu masak maks: <?= e(format_waktu($f['waktu'])) ?></span>
                <input type="range" name="waktu" id="max-time" min="15" max="300" step="15" value="<?= $f['waktu'] ?>" data-auto-submit />
              </label>
              <label class="field">
                <span>Asal resep</span>
                <select name="asal" data-auto-submit>
                  <option value="">Semua</option>
                  <?php foreach ($daftarAsal as $a): ?>
                    <option<?= $a === $f['asal'] ? ' selected' : '' ?>><?= e($a) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <label class="field">
                <span>Sumber resep</span>
                <select name="sumber" data-auto-submit>
                  <option value="semua">Semua resep</option>
                  <option value="saya"<?= $f['sumber'] === 'saya' ? ' selected' : '' ?>>Milik saya</option>
                  <?php foreach ($grupSaya as $g): ?>
                    <option value="<?= $g['id'] ?>"<?= $f['sumber'] === (string) $g['id'] ? ' selected' : '' ?>>Grup: <?= e($g['nama']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            </div>
          </form>

          <div class="chips source-chips" aria-label="Sumber resep">
            <a class="chip<?= $f['sumber'] === 'semua' ? ' is-active' : '' ?>" href="<?= e(url_filter($f, ['sumber' => 'semua'])) ?>">Semua</a>
            <a class="chip<?= $f['sumber'] === 'saya' ? ' is-active' : '' ?>" href="<?= e(url_filter($f, ['sumber' => 'saya'])) ?>"><i data-lucide="user-round"></i>Milik Saya</a>
            <?php foreach ($grupSaya as $g): ?>
              <a class="chip<?= $f['sumber'] === (string) $g['id'] ? ' is-active' : '' ?>" href="<?= e(url_filter($f, ['sumber' => (string) $g['id']])) ?>"><i data-lucide="users"></i><?= e($g['nama']) ?></a>
            <?php endforeach; ?>
          </div>

          <div class="chips" aria-label="Kategori">
            <a class="chip<?= $f['kategori'] === '' ? ' is-active' : '' ?>" href="<?= e(url_filter($f, ['kategori' => ''])) ?>">Semua kategori<?= $f['kategori'] === '' ? ' (' . count($sumber) . ')' : '' ?></a>
            <?php foreach ($kategoriSaya as $k):
                $aktif = $k['nama'] === $f['kategori']; ?>
              <a class="chip<?= $aktif ? ' is-active' : '' ?>" href="<?= e(url_filter($f, ['kategori' => $k['nama']])) ?>"><?= e($k['nama']) ?><?= $aktif ? ' (' . count(array_filter($sumber, fn ($r) => $r['kategori'] === $k['nama'])) . ')' : '' ?></a>
            <?php endforeach; ?>
            <button type="button" class="chip" data-open="#modal-categories"><i data-lucide="pencil"></i> Kelola Kategori</button>
          </div>

          <?php if ($hasil): ?>
            <div class="card-grid wide">
              <?php foreach ($hasil as $r): ?><?= kartu_resep($r) ?><?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty">
              <span class="empty-icon"><i data-lucide="book-open"></i></span>
              <h3 class="heading"><?= $semua ? 'Tidak ada resep yang cocok' : 'Belum ada resep di sini' ?></h3>
              <p class="muted"><?= $semua ? 'Coba ubah kata kunci atau filter.' : 'Yuk tambah resep pertama Anda!' ?></p>
              <?php if ($semua): ?>
                <a class="btn btn-secondary" href="resep.php"><i data-lucide="rotate-ccw"></i>Reset filter</a>
              <?php else: ?>
                <a class="btn btn-primary" href="form.php"><i data-lucide="plus"></i>Tambah Resep</a>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <a class="btn btn-primary fab" href="form.php"><i data-lucide="plus"></i>Tambah Resep</a>
        </section>
<?php
ob_start();
?>
    <dialog class="modal" id="modal-categories">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading">Kelola Kategori</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <div class="modal-body">
          <form method="post" action="proses/kategori.php" class="inline-form">
            <?= csrf_field() ?>
            <input type="hidden" name="aksi" value="tambah" />
            <input type="hidden" name="kembali" value="<?= e(halaman_sekarang()) ?>" />
            <input name="nama" maxlength="50" placeholder="Tambah kategori baru, mis. Kue Basah…" aria-label="Nama kategori baru" required />
            <button type="submit" class="btn btn-primary"><i data-lucide="plus"></i>Tambah</button>
          </form>
          <p class="small muted">Kategori ini milik Anda. Ubah nama lalu tekan tombol centang, atau tekan ikon tempat sampah untuk menghapus. Resep pada kategori yang dihapus dipindahkan ke kategori pertama.</p>
          <div class="stack-sm">
            <?php foreach ($kategoriSaya as $k): ?>
              <form method="post" action="proses/kategori.php" class="inline-form">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $k['id'] ?>" />
                <input type="hidden" name="kembali" value="resep.php" />
                <input name="nama" maxlength="50" value="<?= e($k['nama']) ?>" aria-label="Nama kategori <?= e($k['nama']) ?>" required />
                <button type="submit" name="aksi" value="ubah" class="btn btn-icon" aria-label="Simpan nama kategori"><i data-lucide="check"></i></button>
                <button type="submit" name="aksi" value="hapus" class="btn btn-icon remove" aria-label="Hapus kategori <?= e($k['nama']) ?>" formnovalidate data-confirm="Hapus kategori &quot;<?= e($k['nama']) ?>&quot;?"><i data-lucide="trash-2"></i></button>
              </form>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
    </dialog>
<?php tampil_akhir((string) ob_get_clean()); ?>
