<?php
/**
 * Perencana menu mingguan pribadi (7 hari × 3 waktu makan × beberapa jenis hidangan).
 * Navigasi minggu: menu.php?mulai=YYYY-MM-DD
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$userId = current_user_id();
$mingguIni = senin_dari();
$mulai = get_string('mulai');
$senin = tanggal_valid($mulai) ? senin_dari($mulai) : $mingguIni;
$seninObj = new DateTimeImmutable($senin);
$minggu = $seninObj->modify('+6 days')->format('Y-m-d');
$sebelum = $seninObj->modify('-7 days')->format('Y-m-d');
$sesudah = $seninObj->modify('+7 days')->format('Y-m-d');
$hariIni = date('Y-m-d');

$tanggal = [];
for ($i = 0; $i < 7; $i++) {
    $tanggal[] = $seninObj->modify("+$i days")->format('Y-m-d');
}

$resep = ambil_resep($koneksi, $userId);
$resepPerId = array_column($resep, null, 'id');
$menu = ambil_menu($koneksi, $userId, $senin);

$terisi = 0;
$hidangan = 0;
foreach ($tanggal as $t) {
    foreach (WAKTU_MAKAN as $w) {
        $n = count($menu[$t][$w] ?? []);
        $terisi += $n ? 1 : 0;
        $hidangan += $n;
    }
}
$hariAktif = in_array($hariIni, $tanggal, true) ? $hariIni : $tanggal[0];
$kembali = 'menu.php' . ($senin !== $mingguIni ? '?mulai=' . $senin : '');

/** Satu waktu makan berisi beberapa jenis hidangan. */
function sel_waktu_makan(string $tgl, string $waktu, array $menu, array $resepPerId, string $kembali): string
{
    $label = nama_hari($tgl) . ', ' . $waktu;
    $html = '<div class="meal-slot">';
    $utama = true;
    foreach (HIDANGAN as $jenis => $h) {
        $resepId = $menu[$tgl][$waktu][$jenis] ?? null;
        $r = $resepId ? ($resepPerId[$resepId] ?? null) : null;
        $pick = ' data-pick data-tanggal="' . e($tgl) . '" data-waktu="' . e($waktu) . '" data-jenis="' . e($jenis) . '"'
            . ' data-label="' . e($label) . '" data-jenis-label="' . e($h['label']) . '" data-saran="' . e(implode('|', $h['kategori'])) . '"';
        $html .= '<div class="slot course-slot' . ($utama ? ' is-main' : '') . ($resepId ? '' : ' is-empty') . '">';
        if ($resepId) {
            $html .= '<div class="slot-filled' . ($r ? '' : ' is-missing') . '">'
                . '<button type="button" class="slot-pick"' . $pick . '>'
                . ($r ? '<img src="' . e($r['foto']) . '" alt="" />' : '<span class="slot-missing-icon"><i data-lucide="eye-off"></i></span>')
                . '<span class="course-text"><small class="course-tag"><i data-lucide="' . $h['ikon'] . '"></i><span>' . e($h['label']) . '</span></small>'
                . '<span class="slot-title">' . ($r ? e($r['judul']) : 'Resep tidak lagi tersedia') . '</span></span>'
                . '</button>'
                . '<form method="post" action="proses/menu_atur.php">' . csrf_field()
                . '<input type="hidden" name="tanggal" value="' . e($tgl) . '"><input type="hidden" name="waktu_makan" value="' . e($waktu) . '">'
                . '<input type="hidden" name="jenis_hidangan" value="' . e($jenis) . '"><input type="hidden" name="resep_id" value="">'
                . '<input type="hidden" name="kembali" value="' . e($kembali) . '">'
                . '<button type="submit" class="slot-clear" aria-label="Kosongkan ' . e(mb_strtolower($h['label']) . ' · ' . $label) . '"><i data-lucide="x"></i></button>'
                . '</form></div>';
        } else {
            $html .= '<button type="button" class="slot-empty"' . $pick . ' aria-label="Tambah ' . e(mb_strtolower($h['label']) . ' · ' . $label) . '">'
                . '<i data-lucide="plus"></i><span>' . e($h['label']) . '</span></button>';
        }
        $html .= '</div>';
        $utama = false;
    }
    return $html . '</div>';
}

tampil_awal('Menu Mingguan', 'menu');
?>
        <section class="page" data-page="menu">
          <div class="page-head">
            <div>
              <h1 class="title">Perencana Menu</h1>
              <p class="muted"><?= $terisi ?> dari 21 waktu makan sudah terisi · <?= $hidangan ?> hidangan</p>
            </div>
            <div class="week-nav">
              <a class="btn btn-icon" href="menu.php?mulai=<?= $sebelum ?>" aria-label="Minggu sebelumnya"><i data-lucide="chevron-left"></i></a>
              <span><?= $senin === $mingguIni ? 'Minggu ini · ' : '' ?><?= e(tanggal_pendek($senin) . ' – ' . tanggal_pendek($minggu, true)) ?></span>
              <a class="btn btn-icon" href="menu.php?mulai=<?= $sesudah ?>" aria-label="Minggu berikutnya"><i data-lucide="chevron-right"></i></a>
            </div>
          </div>
          <div class="progress"><div style="width: <?= round($terisi / 21 * 100, 2) ?>%"></div></div>
          <?php if ($senin !== $mingguIni): ?><p class="small form-top"><a class="link" href="menu.php">Kembali ke minggu ini</a></p><?php endif; ?>

          <div class="week-grid">
            <div></div>
            <?php foreach (WAKTU_MAKAN as $w): ?><div class="col-label"><?= e($w) ?></div><?php endforeach; ?>
            <?php foreach ($tanggal as $i => $t): ?>
              <div class="day-label<?= $t === $hariIni ? ' is-today' : '' ?>"><strong><?= NAMA_HARI[$i] ?></strong><small><?= e(tanggal_pendek($t)) ?></small></div>
              <?php foreach (WAKTU_MAKAN as $w): ?><?= sel_waktu_makan($t, $w, $menu, $resepPerId, $kembali) ?><?php endforeach; ?>
            <?php endforeach; ?>
          </div>

          <div class="mobile-planner">
            <div class="day-tabs" role="tablist">
              <?php foreach ($tanggal as $i => $t): ?>
                <button type="button" class="day-tab<?= $t === $hariAktif ? ' is-active' : '' ?>" data-day-tab="<?= $t ?>" role="tab"><?= mb_substr(NAMA_HARI[$i], 0, 3) ?></button>
              <?php endforeach; ?>
            </div>
            <?php foreach ($tanggal as $t): ?>
              <div class="stack" data-day-panel="<?= $t ?>"<?= $t === $hariAktif ? '' : ' hidden' ?>>
                <?php foreach (WAKTU_MAKAN as $w): ?>
                  <div><p class="col-label"><?= e($w) ?></p><?= sel_waktu_makan($t, $w, $menu, $resepPerId, $kembali) ?></div>
                <?php endforeach; ?>
              </div>
            <?php endforeach; ?>
          </div>

          <div class="sticky-action">
            <a class="btn btn-primary btn-lg raised" href="belanja.php<?= $senin !== $mingguIni ? '?mulai=' . $senin : '' ?>"><i data-lucide="shopping-basket"></i>Buat Daftar Belanja</a>
          </div>
        </section>
<?php
ob_start();
?>
    <dialog class="modal" id="modal-pick">
      <div class="modal-box">
        <div class="modal-head"><h2 class="heading" id="pick-title">Pilih resep</h2><button type="button" class="btn btn-icon" data-close aria-label="Tutup"><i data-lucide="x"></i></button></div>
        <form method="post" action="proses/menu_atur.php" class="modal-body" id="pick-form">
          <?= csrf_field() ?>
          <input type="hidden" name="tanggal" />
          <input type="hidden" name="waktu_makan" />
          <input type="hidden" name="jenis_hidangan" />
          <input type="hidden" name="kembali" value="<?= e($kembali) ?>" />
          <div class="search-box"><i data-lucide="search"></i><input type="search" id="pick-search" placeholder="Cari resep…" aria-label="Cari resep" /></div>
          <ul class="pick-list" id="pick-list">
            <?php foreach (array_reverse($resep) as $r): ?>
              <li data-title="<?= e(mb_strtolower($r['judul'])) ?>" data-cat="<?= e($r['kategori']) ?>">
                <button type="submit" name="resep_id" value="<?= $r['id'] ?>" class="pick-item">
                  <img src="<?= e($r['foto']) ?>" alt="" loading="lazy" />
                  <span><strong><?= e($r['judul']) ?></strong><small class="muted"><span class="pick-suggest" hidden>Disarankan · </span><?= e($r['kategori']) ?> · <?= $r['waktu'] ?> mnt<?= $r['milik_saya'] ? '' : ' · dari ' . e($r['pemilik']) ?></small></span>
                </button>
              </li>
            <?php endforeach; ?>
          </ul>
          <p class="muted center pad" id="pick-empty"<?= $resep ? ' hidden' : '' ?>>Resep tidak ditemukan.</p>
        </form>
      </div>
    </dialog>
<?php tampil_akhir((string) ob_get_clean()); ?>
