<?php
/**
 * Detail resep. Bisa dilihat pemilik dan anggota grup tempat resep dibagikan;
 * tombol Edit/Hapus hanya untuk pemilik.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$id = get_int('id');
$r = $id ? resep_terlihat($koneksi, $id, current_user_id()) : null;
if (!$r) {
    gagal('Resep tidak ditemukan atau tidak lagi dibagikan kepada Anda.', PAGE_RESEP);
}

$dariFavorit = get_string('dari') === 'favorit';
$senin = senin_dari();
$hariIni = date('Y-m-d');
$waktuDefault = in_array($r['kategori'], WAKTU_MAKAN, true) ? $r['kategori'] : 'Makan Siang';
$jenisDefault = 'Utama';
foreach (['Camilan', 'Minuman', 'Penutup'] as $jenis) {
    if (in_array($r['kategori'], HIDANGAN[$jenis]['kategori'], true)) {
        $jenisDefault = $jenis;
        break;
    }
}

tampil_awal($r['judul'], 'detail', $dariFavorit ? 'favorit' : 'resep');
?>
        <section class="page narrow-5xl" data-page="detail">
          <a class="btn btn-ghost back no-print" href="<?= $dariFavorit ? 'favorit.php' : 'resep.php' ?>"><i data-lucide="arrow-left"></i><?= $dariFavorit ? 'Resep Favorit' : 'Koleksi Resep' ?></a>

          <div class="detail-photo">
            <img src="<?= e(str_replace('w=800&h=600', 'w=1600&h=900', $r['foto'])) ?>" alt="<?= e($r['judul']) ?>" />
            <?= tombol_favorit($r, 'no-print') ?>
          </div>

          <div class="detail-grid">
            <div>
              <span class="tag"><?= e($r['kategori']) ?></span>
              <h1 class="title-xl"><?= e($r['judul']) ?></h1>
              <?php if ($r['deskripsi'] !== ''): ?><p class="lead"><?= e($r['deskripsi']) ?></p><?php endif; ?>

              <p class="share-info">
                <?php if ($r['milik_saya']): ?>
                  <i data-lucide="share-2"></i>
                  <?= $r['grup'] ? 'Dibagikan ke grup: <strong>' . e(implode(', ', $r['grup'])) . '</strong>' : 'Resep pribadi · belum dibagikan ke grup' ?>
                <?php else: ?>
                  <i data-lucide="users"></i>
                  Dibagikan oleh <strong><?= e($r['pemilik']) ?></strong> ke grup <strong><?= e(implode(', ', $r['grup'])) ?></strong>
                <?php endif; ?>
              </p>

              <dl class="stats">
                <div><i data-lucide="clock"></i><dt>Waktu masak</dt><dd><?= e(format_waktu($r['waktu'])) ?></dd></div>
                <div><i data-lucide="users"></i><dt>Porsi</dt><dd><?= $r['porsi'] ?> orang</dd></div>
                <div><i data-lucide="gauge"></i><dt>Kesulitan</dt><dd><?= e($r['kesulitan']) ?></dd></div>
              </dl>

              <figure class="story">
                <figcaption><i data-lucide="chef-hat"></i>Resep dari: <span><?= e($r['asal']) ?></span></figcaption>
                <?php if ($r['cerita'] !== ''): ?><blockquote>“<?= e($r['cerita']) ?>”</blockquote><?php endif; ?>
              </figure>

              <h2 class="heading-lg spaced">Cara Memasak</h2>
              <ol class="steps">
                <?php foreach ($r['langkah'] as $i => $langkah): ?>
                  <li><span class="step-num solid"><?= $i + 1 ?></span><p><?= e($langkah) ?></p></li>
                <?php endforeach; ?>
              </ol>
            </div>

            <aside class="detail-side">
              <div class="card padded-sm">
                <div class="section-head tight">
                  <h2 class="heading">Bahan-bahan</h2>
                  <div class="servings" aria-label="Atur porsi" data-servings data-base="<?= $r['porsi'] ?>">
                    <button type="button" data-servings-step="-1" aria-label="Kurangi porsi"><i data-lucide="minus"></i></button>
                    <span data-servings-value><?= $r['porsi'] ?> porsi</span>
                    <button type="button" data-servings-step="1" aria-label="Tambah porsi"><i data-lucide="plus"></i></button>
                  </div>
                </div>
                <ul class="check-list" id="detail-ingredients">
                  <?php foreach ($r['bahan'] as $b): ?>
                    <li>
                      <button type="button" class="check-item" data-check>
                        <span class="checkbox"><i data-lucide="check"></i></span>
                        <span class="check-text"><span class="check-name"><?= e($b['nama']) ?></span></span>
                        <span class="check-qty"><strong class="qty" data-qty="<?= e((string) $b['jumlah']) ?>"><?= e(format_jumlah($b['jumlah'])) ?></strong> <span class="unit"><?= e($b['satuan']) ?></span></span>
                      </button>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>

              <div class="action-grid no-print">
                <button type="button" class="btn btn-primary span-2" data-open="#modal-add-menu"><i data-lucide="calendar-plus"></i>Tambah ke Menu</button>
                <button type="button" class="btn btn-secondary" data-open="#modal-timer" id="detail-timer" data-minutes="<?= min($r['waktu'], 60) ?>"><i data-lucide="timer"></i>Timer</button>
                <button type="button" class="btn btn-secondary" data-print><i data-lucide="printer"></i>Cetak</button>
                <?php if ($r['milik_saya']): ?>
                  <a class="btn btn-secondary" href="form.php?id=<?= $r['id'] ?>"><i data-lucide="pencil"></i>Edit</a>
                  <button type="button" class="btn btn-ghost danger" data-open="#modal-delete"><i data-lucide="trash-2"></i>Hapus</button>
                <?php endif; ?>
              </div>
            </aside>
          </div>
        </section>
<?php
ob_start();
?>
    <dialog class="modal" id="modal-add-menu">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading">Tambah ke Menu</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <form method="post" action="proses/menu_atur.php" class="modal-body">
          <?= csrf_field() ?>
          <input type="hidden" name="resep_id" value="<?= $r['id'] ?>" />
          <input type="hidden" name="kembali" value="<?= e(halaman_sekarang()) ?>" />
          <p class="label">Hari (minggu ini)</p>
          <div class="chip-wrap" data-chip-group>
            <?php for ($i = 0; $i < 7; $i++):
                $tgl = (new DateTimeImmutable($senin))->modify("+$i days")->format('Y-m-d'); ?>
              <label class="chip<?= $tgl === $hariIni ? ' is-active' : '' ?>"><input type="radio" name="tanggal" value="<?= $tgl ?>"<?= $tgl === $hariIni ? ' checked' : '' ?> /><?= NAMA_HARI[$i] ?></label>
            <?php endfor; ?>
          </div>
          <p class="label">Waktu makan</p>
          <div class="chip-wrap" data-chip-group>
            <?php foreach (WAKTU_MAKAN as $w): ?>
              <label class="chip<?= $w === $waktuDefault ? ' is-active' : '' ?>"><input type="radio" name="waktu_makan" value="<?= e($w) ?>"<?= $w === $waktuDefault ? ' checked' : '' ?> /><?= e($w) ?></label>
            <?php endforeach; ?>
          </div>
          <p class="label">Jenis hidangan</p>
          <div class="chip-wrap" data-chip-group>
            <?php foreach (HIDANGAN as $jenis => $h): ?>
              <label class="chip<?= $jenis === $jenisDefault ? ' is-active' : '' ?>"><input type="radio" name="jenis_hidangan" value="<?= e($jenis) ?>"<?= $jenis === $jenisDefault ? ' checked' : '' ?> /><?= e($h['label']) ?></label>
            <?php endforeach; ?>
          </div>
          <button type="submit" class="btn btn-primary btn-block">Simpan ke Menu</button>
        </form>
      </div>
    </dialog>

    <dialog class="modal" id="modal-timer">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading">Timer Memasak</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <div class="modal-body">
          <p class="timer-display" id="timer-display">00:00</p>
          <div class="center-row">
            <button type="button" class="btn btn-secondary" id="timer-minus">−5 mnt</button>
            <button type="button" class="btn btn-primary timer-run" id="timer-run">Mulai</button>
            <button type="button" class="btn btn-secondary" id="timer-plus">+5 mnt</button>
          </div>
        </div>
      </div>
    </dialog>

    <?php if ($r['milik_saya']): ?>
    <dialog class="modal" id="modal-delete">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading">Hapus resep?</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <form method="post" action="proses/resep_hapus.php" class="modal-body">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>" />
          <p class="muted">“<?= e($r['judul']) ?>” akan dihapus dari buku resep Anda<?= $r['grup'] ? ' dan dari grup tempat resep ini dibagikan' : '' ?>. Tindakan ini tidak bisa dibatalkan.</p>
          <div class="end-row">
            <button type="button" class="btn btn-secondary" data-close>Batal</button>
            <button type="submit" class="btn btn-primary btn-danger">Ya, hapus</button>
          </div>
        </form>
      </div>
    </dialog>
    <?php endif; ?>
<?php tampil_akhir((string) ob_get_clean()); ?>
