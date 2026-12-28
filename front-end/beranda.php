<?php
/**
 * Beranda: sapaan, pintasan, menu hari ini, resep terbaru, sorotan resep warisan, dan ringkasan grup.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$userId = current_user_id();
$hariIni = date('Y-m-d');
$jam = (int) date('G');
$sapaan = $jam < 11 ? 'Selamat pagi' : ($jam < 15 ? 'Selamat siang' : ($jam < 18 ? 'Selamat sore' : 'Selamat malam'));

$semuaResep = ambil_resep($koneksi, $userId);
$resepPerId = array_column($semuaResep, null, 'id');
$menu = ambil_menu($koneksi, $userId, senin_dari($hariIni));
$terbaru = array_slice(array_reverse($semuaResep), 0, 6);
$warisan = null;
foreach ($semuaResep as $r) {
    if ($r['cerita'] !== '') {
        $warisan = $r;
        break;
    }
}
$grupSaya = ambil_grup_saya($koneksi, $userId);

tampil_awal('Beranda', 'beranda');
?>
        <section class="page" data-page="beranda">
          <header class="home-header">
            <div>
              <p class="eyebrow"><?= e(nama_hari($hariIni) . ', ' . tanggal_panjang($hariIni)) ?></p>
              <h1 class="title"><?= e($sapaan . ', ' . explode(' ', current_user_nama())[0] . '!') ?><br /><em class="primary">Hari ini masak apa?</em></h1>
            </div>
            <div class="quick-actions">
              <a class="quick" href="form.php"><span class="quick-icon"><i data-lucide="plus"></i></span>Tambah Resep</a>
              <a class="quick" href="menu.php"><span class="quick-icon"><i data-lucide="calendar-days"></i></span>Susun Menu</a>
              <a class="quick" href="belanja.php"><span class="quick-icon"><i data-lucide="shopping-basket"></i></span>Daftar Belanja</a>
            </div>
          </header>

          <section class="card padded">
            <div class="section-head">
              <h2 class="heading">Menu Hari Ini</h2>
              <a class="btn btn-ghost" href="menu.php">Ubah menu <i data-lucide="arrow-right"></i></a>
            </div>
            <div class="today-grid">
              <?php foreach (WAKTU_MAKAN as $waktu):
                  $id = $menu[$hariIni][$waktu]['Utama'] ?? null;
                  $r = $id ? ($resepPerId[$id] ?? null) : null; ?>
                <a class="today-item" href="<?= $r ? 'detail.php?id=' . $r['id'] : 'menu.php' ?>">
                  <?php if ($r): ?><img src="<?= e($r['foto']) ?>" alt="" /><?php else: ?><span class="today-empty"><i data-lucide="plus"></i></span><?php endif; ?>
                  <span>
                    <span class="slot-label"><i data-lucide="<?= IKON_WAKTU_MAKAN[$waktu] ?>"></i><span><?= e($waktu) ?></span></span>
                    <span class="today-title"><?= $r ? e($r['judul']) : ($id ? 'Resep tidak lagi tersedia' : 'Belum dipilih') ?></span>
                  </span>
                </a>
              <?php endforeach; ?>
            </div>
          </section>

          <section>
            <div class="section-head">
              <h2 class="heading-lg">Resep Terbaru</h2>
              <a class="btn btn-ghost" href="resep.php">Lihat semua <i data-lucide="arrow-right"></i></a>
            </div>
            <div class="scroller">
              <?php foreach ($terbaru as $r): ?><?= kartu_resep($r, true) ?><?php endforeach; ?>
              <?php if (!$terbaru): ?><p class="muted">Belum ada resep. <a class="link" href="form.php">Tambah resep pertama</a></p><?php endif; ?>
            </div>
          </section>

          <section class="card padded">
            <div class="section-head">
              <h2 class="heading">Grup Berbagi Resep</h2>
              <a class="btn btn-ghost" href="grup.php">Kelola grup <i data-lucide="arrow-right"></i></a>
            </div>
            <?php if ($grupSaya): ?>
              <ul class="group-mini-list">
                <?php foreach ($grupSaya as $g): ?>
                  <li>
                    <a class="group-mini" href="grup-detail.php?id=<?= $g['id'] ?>">
                      <?= avatar($g['nama']) ?>
                      <span><strong><?= e($g['nama']) ?></strong><small class="muted"><?= $g['jumlah_anggota'] ?> orang · <?= $g['jumlah_resep'] ?> resep dibagikan</small></span>
                    </a>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="muted">Anda belum bergabung ke grup. Buat grup untuk keluarga atau teman, lalu bagikan tautan undangannya.</p>
              <a class="btn btn-primary form-top" href="grup.php"><i data-lucide="users"></i>Buat atau Gabung Grup</a>
            <?php endif; ?>
          </section>

          <?php if ($warisan): ?>
          <section class="heirloom">
            <div class="heirloom-photo"><img src="<?= e($warisan['foto']) ?>" alt="<?= e($warisan['judul']) ?>" /></div>
            <div class="heirloom-text">
              <span class="pill-accent">Resep Warisan</span>
              <h2 class="heading-lg"><?= e($warisan['judul']) ?></h2>
              <p class="heirloom-story">“<?= e($warisan['cerita']) ?>”</p>
              <p class="heirloom-origin">— <?= e($warisan['asal']) ?></p>
              <a class="btn btn-primary" href="detail.php?id=<?= $warisan['id'] ?>">Buka resep <i data-lucide="arrow-right"></i></a>
            </div>
          </section>
          <?php endif; ?>
        </section>
<?php tampil_akhir(); ?>
