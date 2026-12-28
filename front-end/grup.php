<?php
/**
 * Daftar grup yang diikuti, buat grup baru, dan gabung dengan kode undangan.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$grupSaya = ambil_grup_saya($koneksi, current_user_id());
$old = take_old();

tampil_awal('Grup', 'grup');
?>
        <section class="page" data-page="grup">
          <div class="page-head">
            <div>
              <h1 class="title">Grup Saya</h1>
              <p class="muted">Bagikan resep ke keluarga, teman, atau komunitas. Anda bisa membuat dan mengikuti lebih dari satu grup.</p>
            </div>
          </div>

          <div class="group-actions">
            <form method="post" action="proses/grup_buat.php" class="panel form-card">
              <h2 class="heading with-icon"><i data-lucide="users-round" class="primary"></i>Buat Grup Baru</h2>
              <?= csrf_field() ?>
              <label class="field">
                <span>Nama grup</span>
                <input name="nama" maxlength="<?= GRUP_NAMA_MAKS ?>" placeholder="mis. Keluarga Besar, Teman Kos, Arisan" value="<?= e($old['nama_grup'] ?? '') ?>" required />
              </label>
              <div><button type="submit" class="btn btn-primary"><i data-lucide="plus"></i>Buat Grup</button></div>
            </form>

            <form method="get" action="gabung.php" class="panel form-card">
              <h2 class="heading with-icon"><i data-lucide="ticket" class="primary"></i>Gabung dengan Kode</h2>
              <label class="field">
                <span>Kode undangan</span>
                <input name="kode" class="code-input" maxlength="12" placeholder="mis. AB7K9QXZ" autocomplete="off" required />
                <small class="hint">Minta kode atau tautan undangan dari pembuat grup.</small>
              </label>
              <div><button type="submit" class="btn btn-secondary"><i data-lucide="log-in"></i>Lanjutkan</button></div>
            </form>
          </div>

          <h2 class="heading-lg section-gap">Grup yang Anda ikuti</h2>
          <?php if ($grupSaya): ?>
            <ul class="group-grid">
              <?php foreach ($grupSaya as $g): ?>
                <li>
                  <a class="group-card" href="grup-detail.php?id=<?= $g['id'] ?>">
                    <?= avatar($g['nama'], 'avatar-lg') ?>
                    <span class="group-card-text">
                      <strong class="heading"><?= e($g['nama']) ?></strong>
                      <span class="muted small"><?= $g['jumlah_anggota'] ?> orang · <?= $g['jumlah_resep'] ?> resep dibagikan</span>
                      <span class="small"><?= $g['saya_pembuat'] ? '<span class="role is-owner">Dibuat oleh Anda</span>' : 'Dibuat oleh ' . e($g['pembuat']) ?></span>
                    </span>
                    <i data-lucide="chevron-right" class="muted"></i>
                  </a>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php else: ?>
            <div class="empty">
              <span class="empty-icon"><i data-lucide="users"></i></span>
              <h3 class="heading">Belum ada grup</h3>
              <p class="muted">Buat grup pertama Anda lalu bagikan tautan undangannya, atau masukkan kode undangan dari orang lain.</p>
            </div>
          <?php endif; ?>
        </section>
<?php tampil_akhir(); ?>
