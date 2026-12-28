<?php
/**
 * Detail grup: kode & tautan undangan, anggota, resep yang dibagikan, dan aktivitas.
 * Pembuat grup dapat mengganti nama, membuat kode baru, mengeluarkan anggota, dan menghapus grup.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$userId = current_user_id();
$id = get_int('id');
$g = $id ? grup_untuk_anggota($koneksi, $id, $userId) : null;
if (!$g) {
    gagal('Grup tidak ditemukan atau Anda bukan anggota grup tersebut.', PAGE_GRUP);
}
$anggota = ambil_anggota_grup($koneksi, $g['id']);
$resep = array_reverse(ambil_resep($koneksi, $userId, ['grup' => $g['id']]));
$aktivitas = ambil_aktivitas($koneksi, $g['id']);
$tautan = tautan_undangan($g['kode']);

tampil_awal($g['nama'], 'grup');
?>
        <section class="page" data-page="grup-detail">
          <a class="btn btn-ghost back" href="grup.php"><i data-lucide="arrow-left"></i>Semua Grup</a>
          <div class="family-layout">
            <div class="stack-lg">
              <header class="family-hero">
                <p class="hero-label">Grup<?= $g['saya_pembuat'] ? ' · dibuat oleh Anda' : ' · dibuat oleh ' . e($g['pembuat']) ?></p>
                <h1 class="title"><?= e($g['nama']) ?></h1>
                <p class="hero-sub"><?= $g['jumlah_anggota'] ?> orang · <?= $g['jumlah_resep'] ?> resep dibagikan</p>
                <div class="hero-row">
                  <span class="family-code" aria-label="Kode undangan"><?= e($g['kode']) ?></span>
                  <button type="button" class="btn btn-secondary no-border" data-copy="<?= e($g['kode']) ?>" data-copy-done="Kode undangan disalin"><i data-lucide="copy"></i>Salin Kode</button>
                  <button type="button" class="btn btn-secondary no-border" data-copy="<?= e($tautan) ?>" data-copy-done="Tautan undangan disalin"><i data-lucide="link"></i>Salin Tautan</button>
                </div>
                <p class="hero-link"><?= e($tautan) ?></p>
              </header>

              <section>
                <div class="section-head">
                  <h2 class="heading-lg">Anggota (<?= count($anggota) ?>)</h2>
                </div>
                <ul class="list-card">
                  <?php foreach ($anggota as $a):
                      $saya = (int) $a['id'] === $userId; ?>
                    <li class="member">
                      <?= avatar((string) $a['nama']) ?>
                      <div class="member-text">
                        <p class="member-name"><?= e($a['nama']) ?><?= $saya ? ' (Anda)' : '' ?></p>
                        <p class="small muted member-sub"><?= e($a['email']) ?> · bergabung <?= e(waktu_lalu((int) $a['bergabung'])) ?></p>
                      </div>
                      <?php if ($a['pembuat']): ?><span class="role is-owner">Pembuat grup</span><?php endif; ?>
                      <?php if ($g['saya_pembuat'] && !$a['pembuat']): ?>
                        <form method="post" action="proses/grup_keluarkan_anggota.php" data-confirm="Keluarkan <?= e($a['nama']) ?> dari grup? Resep miliknya tidak lagi dibagikan ke grup ini.">
                          <?= csrf_field() ?>
                          <input type="hidden" name="grup_id" value="<?= $g['id'] ?>" />
                          <input type="hidden" name="user_id" value="<?= (int) $a['id'] ?>" />
                          <button type="submit" class="btn btn-icon remove" aria-label="Keluarkan <?= e($a['nama']) ?>"><i data-lucide="user-minus"></i></button>
                        </form>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </section>

              <section>
                <div class="section-head">
                  <h2 class="heading-lg">Resep Dibagikan (<?= count($resep) ?>)</h2>
                  <a class="btn btn-ghost" href="resep.php?sumber=<?= $g['id'] ?>">Buka di koleksi <i data-lucide="arrow-right"></i></a>
                </div>
                <?php if ($resep): ?>
                  <div class="card-grid">
                    <?php foreach (array_slice($resep, 0, 6) as $r): ?><?= kartu_resep($r) ?><?php endforeach; ?>
                  </div>
                <?php else: ?>
                  <p class="muted">Belum ada resep yang dibagikan. Centang grup ini di bagian <strong>Bagikan ke grup</strong> saat menambah atau mengedit resep.</p>
                <?php endif; ?>
              </section>
            </div>

            <div class="stack-lg">
              <?php if ($g['saya_pembuat']): ?>
                <section class="panel form-card">
                  <h2 class="heading with-icon"><i data-lucide="settings" class="primary"></i>Kelola Grup</h2>
                  <form method="post" action="proses/grup_ubah.php" class="stack-sm">
                    <?= csrf_field() ?>
                    <input type="hidden" name="grup_id" value="<?= $g['id'] ?>" />
                    <label class="field">
                      <span>Nama grup</span>
                      <input name="nama" maxlength="<?= GRUP_NAMA_MAKS ?>" value="<?= e($g['nama']) ?>" required />
                    </label>
                    <div><button type="submit" class="btn btn-secondary">Simpan Nama</button></div>
                  </form>
                  <form method="post" action="proses/grup_kode_baru.php" data-confirm="Buat kode undangan baru? Kode dan tautan lama langsung tidak berlaku.">
                    <?= csrf_field() ?>
                    <input type="hidden" name="grup_id" value="<?= $g['id'] ?>" />
                    <p class="small muted">Kode tersebar ke orang yang salah? Buat kode baru agar kode dan tautan lama tidak berlaku lagi.</p>
                    <button type="submit" class="btn btn-secondary form-top"><i data-lucide="refresh-cw"></i>Buat Kode Baru</button>
                  </form>
                  <div>
                    <button type="button" class="btn btn-ghost danger" data-open="#modal-hapus-grup"><i data-lucide="trash-2"></i>Hapus Grup</button>
                  </div>
                </section>
              <?php else: ?>
                <section class="panel form-card">
                  <h2 class="heading with-icon"><i data-lucide="log-out" class="primary"></i>Keluar dari Grup</h2>
                  <p class="small muted">Setelah keluar, Anda tidak lagi melihat resep grup ini dan resep Anda berhenti dibagikan ke grup ini.</p>
                  <form method="post" action="proses/grup_keluar.php" data-confirm="Keluar dari grup <?= e($g['nama']) ?>?">
                    <?= csrf_field() ?>
                    <input type="hidden" name="grup_id" value="<?= $g['id'] ?>" />
                    <button type="submit" class="btn btn-ghost danger"><i data-lucide="log-out"></i>Keluar dari Grup</button>
                  </form>
                </section>
              <?php endif; ?>

              <section>
                <h2 class="heading">Aktivitas Terbaru</h2>
                <?php if ($aktivitas): ?>
                  <ol class="timeline">
                    <?php foreach ($aktivitas as $a): ?>
                      <li>
                        <p><strong><?= e($a['nama_pelaku']) ?></strong> <span><?= e($a['aksi']) ?></span> <strong class="obj"><?= e($a['objek']) ?></strong></p>
                        <p class="small muted"><?= e(waktu_lalu($a['waktu'])) ?></p>
                      </li>
                    <?php endforeach; ?>
                  </ol>
                <?php else: ?>
                  <p class="muted form-top">Belum ada aktivitas.</p>
                <?php endif; ?>
              </section>
            </div>
          </div>
        </section>
<?php
ob_start();
if ($g['saya_pembuat']):
?>
    <dialog class="modal" id="modal-hapus-grup">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading">Hapus grup?</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <form method="post" action="proses/grup_hapus.php" class="modal-body">
          <?= csrf_field() ?>
          <input type="hidden" name="grup_id" value="<?= $g['id'] ?>" />
          <p class="muted">Grup <strong class="ink"><?= e($g['nama']) ?></strong> beserta keanggotaan dan aktivitasnya akan dihapus. Resep anggota tidak ikut terhapus, hanya berhenti dibagikan ke grup ini.</p>
          <div class="end-row">
            <button type="button" class="btn btn-secondary" data-close>Batal</button>
            <button type="submit" class="btn btn-primary btn-danger">Ya, hapus grup</button>
          </div>
        </form>
      </div>
    </dialog>
<?php
endif;
tampil_akhir((string) ob_get_clean());
?>
