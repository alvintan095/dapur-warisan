<?php
/**
 * Konfirmasi gabung grup dari tautan undangan (gabung.php?kode=XXXX) atau kode yang diketik.
 * Pengguna yang belum masuk diarahkan ke halaman masuk/daftar, lalu dikembalikan ke sini.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

$kode = normalisasi_kode(get_string('kode'));

if (!is_logged_in()) {
    if ($kode !== '') {
        $_SESSION['gabung_kode'] = $kode;
    }
    gagal('Masuk atau daftar untuk bergabung ke grup.', PAGE_LOGIN);
}

$g = grup_dari_kode($koneksi, $kode);
$sudahAnggota = $g && adalah_anggota($koneksi, $g['id'], current_user_id());

tampil_awal('Gabung Grup', 'gabung', 'grup');
?>
        <section class="page narrow-2xl" data-page="gabung">
          <a class="btn btn-ghost back" href="grup.php"><i data-lucide="arrow-left"></i>Grup Saya</a>
          <?php if (!$g): ?>
            <div class="empty">
              <span class="empty-icon"><i data-lucide="link-2-off"></i></span>
              <h1 class="heading">Kode undangan tidak berlaku</h1>
              <p class="muted">Kode undangan tidak ditemukan atau sudah tidak berlaku. Minta kode atau tautan terbaru dari pembuat grup.</p>
              <a class="btn btn-primary" href="grup.php"><i data-lucide="users"></i>Ke Halaman Grup</a>
            </div>
          <?php else: ?>
            <section class="panel join-card">
              <?= avatar($g['nama'], 'avatar-lg') ?>
              <p class="hero-label muted">Undangan grup</p>
              <h1 class="title"><?= e($g['nama']) ?></h1>
              <p class="muted">Dibuat oleh <strong class="ink"><?= e($g['pembuat']) ?></strong> · <?= $g['jumlah_anggota'] ?> orang · <?= $g['jumlah_resep'] ?> resep dibagikan</p>
              <?php if ($sudahAnggota): ?>
                <p class="notice"><i data-lucide="circle-check"></i><span>Anda sudah tergabung di grup ini.</span></p>
                <a class="btn btn-primary btn-lg" href="grup-detail.php?id=<?= $g['id'] ?>">Buka Grup</a>
              <?php else: ?>
                <p class="small muted">Setelah bergabung, Anda dapat melihat resep yang dibagikan anggota dan membagikan resep Anda ke grup ini.</p>
                <form method="post" action="proses/grup_gabung.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="kode" value="<?= e($g['kode']) ?>" />
                  <button type="submit" class="btn btn-primary btn-lg"><i data-lucide="user-plus"></i>Gabung ke Grup</button>
                </form>
              <?php endif; ?>
            </section>
          <?php endif; ?>
        </section>
<?php tampil_akhir(); ?>
