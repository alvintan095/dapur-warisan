<?php
/**
 * Resep Favorit milik pengguna (hanya resep yang masih dapat ia lihat).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$favorit = array_reverse(ambil_resep($koneksi, current_user_id(), ['favorit' => true]));
$cari = get_string('q');
$q = mb_strtolower($cari);
$hasil = array_values(array_filter($favorit, fn ($r) => $q === ''
    || str_contains(mb_strtolower($r['judul']), $q)
    || str_contains(mb_strtolower($r['kategori']), $q)
    || str_contains(mb_strtolower($r['asal']), $q)
    || (bool) array_filter($r['bahan'], fn ($b) => str_contains(mb_strtolower($b['nama']), $q))));

tampil_awal('Resep Favorit', 'favorit');
?>
        <section class="page" data-page="favorit">
          <div class="page-head">
            <div>
              <h1 class="title">Resep Favorit</h1>
              <p class="muted"><?= count($favorit) ?> resep Anda sukai</p>
            </div>
            <a class="btn btn-secondary" href="resep.php"><i data-lucide="book-open"></i>Jelajahi Koleksi</a>
          </div>

          <form method="get" action="favorit.php" class="toolbar">
            <div class="search-box">
              <i data-lucide="search"></i>
              <input type="search" name="q" value="<?= e($cari) ?>" placeholder="Cari di dalam resep favorit…" aria-label="Cari resep favorit" />
            </div>
            <button type="submit" class="btn btn-secondary">Cari</button>
          </form>

          <?php if ($hasil): ?>
            <div class="card-grid wide">
              <?php foreach ($hasil as $r): ?><?= kartu_resep($r) ?><?php endforeach; ?>
            </div>
          <?php else: ?>
            <div class="empty">
              <span class="empty-icon"><i data-lucide="heart"></i></span>
              <h3 class="heading"><?= $favorit ? 'Tidak ada favorit yang cocok' : 'Belum ada resep favorit' ?></h3>
              <p class="muted"><?= $favorit ? 'Coba kata kunci lain.' : 'Tekan ikon hati pada resep yang Anda sukai agar tersimpan di halaman ini.' ?></p>
              <a class="btn btn-primary" href="<?= $favorit ? 'favorit.php' : 'resep.php' ?>"><i data-lucide="book-open"></i><?= $favorit ? 'Tampilkan semua favorit' : 'Lihat Koleksi Resep' ?></a>
            </div>
          <?php endif; ?>
        </section>
<?php tampil_akhir(); ?>
