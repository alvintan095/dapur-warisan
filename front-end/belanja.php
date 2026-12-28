<?php
/**
 * Daftar belanja yang dibuat server dari menu pribadi minggu ini (bahan sama digabung + perkiraan biaya).
 * Status centang & barang tambahan disimpan di sessionStorage peramban oleh app.js.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/belanja.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$mulai = get_string('mulai');
$senin = tanggal_valid($mulai) ? senin_dari($mulai) : senin_dari();
$mingguIni = $senin === senin_dari();
$barang = daftar_belanja($koneksi, current_user_id(), $senin);
$total = array_sum(array_column($barang, 'biaya'));
$estimasi = count(array_filter($barang, fn ($b) => $b['estimasi']));

function baris_belanja(array $b): string
{
    $sub = ($b['estimasi'] ? '± ' : '') . format_rupiah($b['biaya']) . ($b['estimasi'] ? ' (estimasi)' : '')
        . ($b['untuk'] ? ' · untuk ' . implode(', ', $b['untuk']) : '');
    $qty = $b['satuan'] !== ''
        ? '<span class="check-qty"><strong class="qty">' . e(format_jumlah($b['jumlah'])) . '</strong> <span class="unit">' . e($b['satuan']) . '</span></span>'
        : '';
    return '<li><button type="button" class="check-item compact" data-shop-item data-key="' . e($b['kunci']) . '" data-cost="' . $b['biaya'] . '"'
        . ' data-copy-line="' . e('- ' . $b['nama'] . ($b['satuan'] !== '' ? ' ' . format_jumlah($b['jumlah']) . ' ' . $b['satuan'] : '')) . '">'
        . '<span class="checkbox"><i data-lucide="check"></i></span>'
        . '<span class="check-text"><span class="check-name">' . e($b['nama']) . '</span><span class="check-sub">' . e($sub) . '</span></span>'
        . $qty . '</button></li>';
}

tampil_awal('Daftar Belanja', 'belanja');
?>
        <section class="page" data-page="belanja">
          <div class="shop-layout">
            <div>
              <h1 class="title">Daftar Belanja</h1>
              <p class="muted">Dibuat otomatis dari menu <?= $mingguIni ? 'minggu ini' : 'minggu ' . e(tanggal_pendek($senin, true)) ?> · bahan yang sama sudah digabung</p>

              <form id="shop-add" class="inline-form">
                <input name="extra" class="shop-add-name" placeholder="Tambah barang lain, mis. minyak goreng" aria-label="Nama barang" maxlength="100" required />
                <input name="qty" class="shop-add-qty" type="number" inputmode="decimal" min="0.1" step="any" value="1" placeholder="Jumlah" aria-label="Jumlah barang" required />
                <select name="unit" class="shop-add-unit" aria-label="Satuan">
                  <option>kemasan</option>
                  <?php foreach (SATUAN as $s): ?><option><?= e($s) ?></option><?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary"><i data-lucide="plus"></i><span class="hide-mobile">Tambah</span></button>
              </form>

              <div id="shop-groups" class="shop-groups-compact" data-week="<?= e($senin) ?>">
                <?php foreach (KELOMPOK_BELANJA as $kelompok):
                    $daftar = array_values(array_filter($barang, fn ($b) => $b['kelompok'] === $kelompok));
                    if (!$daftar) {
                        continue;
                    } ?>
                  <section class="panel shop-group-card">
                    <h2 class="group-title"><span><?= e($kelompok) ?></span><small><?= count($daftar) ?> barang · <?= e(format_rupiah(array_sum(array_column($daftar, 'biaya')))) ?></small></h2>
                    <ul class="check-list shop-compact-list">
                      <?php foreach ($daftar as $b): ?><?= baris_belanja($b) ?><?php endforeach; ?>
                    </ul>
                  </section>
                <?php endforeach; ?>
                <section class="panel shop-group-card" id="shop-extra-group" hidden>
                  <h2 class="group-title"><span>Tambahan</span><small id="shop-extra-summary"></small></h2>
                  <ul class="check-list shop-compact-list" id="shop-extra-list"></ul>
                </section>
              </div>

              <div class="empty" id="shop-empty"<?= $barang ? ' hidden' : '' ?>>
                <i data-lucide="shopping-basket" class="big-icon"></i>
                <p class="heading">Daftar belanja masih kosong</p>
                <p class="muted">Isi menu mingguan dulu, nanti bahan-bahannya muncul di sini.</p>
                <a class="btn btn-primary" href="menu.php<?= $mingguIni ? '' : '?mulai=' . $senin ?>">Susun Menu</a>
              </div>
            </div>

            <aside class="side-sticky">
              <div class="shop-summary">
                <p class="summary-label">Progres belanja</p>
                <p class="summary-big"><span id="shop-done">0</span><small>/<span id="shop-total"><?= count($barang) ?></span></small></p>
                <div class="progress light"><div id="shop-progress" style="width: 0%"></div></div>
                <div class="summary-cost">
                  <p>Perkiraan biaya</p>
                  <p class="summary-price" id="shop-cost"><?= e(format_rupiah($total)) ?></p>
                  <p><small id="shop-remaining">Sisa belum dibeli: <?= e(format_rupiah($total)) ?></small></p>
                  <p class="summary-source"><small><?= e(SUMBER_HARGA) ?><?= $estimasi ? ' · ' . $estimasi . ' barang memakai harga estimasi' : '' ?></small></p>
                </div>
              </div>
              <div class="three-buttons">
                <button type="button" class="btn btn-secondary stacked" data-print><i data-lucide="printer"></i>Cetak</button>
                <button type="button" class="btn btn-secondary stacked" id="shop-share"><i data-lucide="share-2"></i>Salin</button>
                <button type="button" class="btn btn-secondary stacked" id="shop-reset"><i data-lucide="rotate-ccw"></i>Reset</button>
              </div>
            </aside>
          </div>
        </section>
<?php
ob_start();
?>
    <template id="tpl-shop-extra">
      <li>
        <button type="button" class="check-item compact" data-shop-item>
          <span class="checkbox"><i data-lucide="check"></i></span>
          <span class="check-text"><span class="check-name"></span><span class="check-sub"></span></span>
          <span class="check-qty"><strong class="qty"></strong> <span class="unit"></span></span>
        </button>
      </li>
    </template>
<?php tampil_akhir((string) ob_get_clean()); ?>
