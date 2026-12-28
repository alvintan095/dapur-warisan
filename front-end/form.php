<?php
/**
 * Formulir tambah resep, atau edit resep bila ?id= diberikan (hanya pemilik).
 * Revisi 2: nama resep dikunci saat edit; server juga mengabaikan `judul` di proses/resep_ubah.php.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$userId = current_user_id();
$id = get_int('id');
$resep = null;
if ($id) {
    $resep = resep_terlihat($koneksi, $id, $userId);
    if (!$resep || !$resep['milik_saya']) {
        gagal('Hanya pemilik resep yang dapat mengubah resep ini.', $resep ? PAGE_RESEP_DETAIL . '?id=' . $id : PAGE_RESEP);
    }
}
$edit = $resep !== null;
$kategori = ambil_kategori($koneksi, $userId);
$grupSaya = ambil_grup_saya($koneksi, $userId);

/* Nilai formulir: old input (setelah validasi gagal) > data resep > bawaan */
$old = take_old();
$kategoriBawaan = 0;
foreach ($kategori as $k) {
    if ($k['nama'] === 'Makan Malam') {
        $kategoriBawaan = $k['id'];
    }
}
$v = [
    'judul'             => $resep['judul'] ?? '',
    'deskripsi'         => $resep['deskripsi'] ?? '',
    'kategori_id'       => $resep['kategori_id'] ?? ($kategoriBawaan ?: ($kategori[0]['id'] ?? 0)),
    'tingkat_kesulitan' => $resep['kesulitan'] ?? 'Mudah',
    'waktu_masak'       => $resep['waktu'] ?? 30,
    'porsi'             => $resep['porsi'] ?? 4,
    'asal'              => $resep['asal_asli'] ?? '',
    'cerita'            => $resep['cerita'] ?? '',
    'bahan'             => $resep['bahan'] ?? [['nama' => '', 'jumlah' => 1, 'satuan' => 'gram', 'kelompok' => 'Bumbu']],
    'langkah'           => $resep['langkah'] ?? [''],
    'grup'              => $resep ? array_keys($resep['grup']) : [],
];
if ($old) {
    $v = array_merge($v, array_intersect_key($old, $v));
    if ($edit) {
        $v['judul'] = $resep['judul'];
    }
    $v['bahan'] = $v['bahan'] ?: [['nama' => '', 'jumlah' => 1, 'satuan' => 'gram', 'kelompok' => 'Bumbu']];
    $v['langkah'] = $v['langkah'] ?: [''];
}

function opsi_satuan(string $pilih): string
{
    $daftar = SATUAN;
    if ($pilih !== '' && !in_array($pilih, $daftar, true)) {
        $daftar[] = $pilih;
    }
    $html = '';
    foreach ($daftar as $s) {
        $html .= '<option' . ($s === $pilih ? ' selected' : '') . '>' . e($s) . '</option>';
    }
    return $html;
}

function baris_bahan(int|string $i, array $b): string
{
    $kelompok = '';
    foreach (KELOMPOK_BAHAN as $k) {
        $kelompok .= '<option' . ($k === $b['kelompok'] ? ' selected' : '') . '>' . $k . '</option>';
    }
    $n = 'bahan[' . $i . ']';
    return '<div class="ingredient-row">'
        . '<input class="ing-name" name="' . $n . '[nama]" aria-label="Nama bahan" placeholder="Nama bahan" maxlength="100" value="' . e($b['nama']) . '" />'
        . '<input class="ing-qty" name="' . $n . '[jumlah]" aria-label="Jumlah" type="number" min="0" max="999999.99" step="any" value="' . e(format_angka_input((float) $b['jumlah'])) . '" />'
        . '<select class="ing-unit" name="' . $n . '[satuan]" aria-label="Satuan">' . opsi_satuan((string) $b['satuan']) . '</select>'
        . '<select class="ing-cat" name="' . $n . '[kelompok]" aria-label="Jenis bahan">' . $kelompok . '</select>'
        . '<button type="button" class="btn btn-icon remove" data-remove-row aria-label="Hapus bahan"><i data-lucide="trash-2"></i></button>'
        . '</div>';
}

function baris_langkah(string $teks): string
{
    return '<div class="step-row" draggable="true">'
        . '<span class="grip" aria-label="Seret untuk mengurutkan"><i data-lucide="grip-vertical"></i></span>'
        . '<span class="step-num"></span>'
        . '<textarea name="langkah[]" rows="2" placeholder="Tulis langkahnya…">' . e($teks) . '</textarea>'
        . '<button type="button" class="btn btn-icon remove" data-remove-row aria-label="Hapus langkah"><i data-lucide="trash-2"></i></button>'
        . '</div>';
}

function format_angka_input(float $n): string
{
    return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
}

$batal = $edit ? 'detail.php?id=' . $resep['id'] : 'resep.php';

tampil_awal($edit ? 'Edit Resep' : 'Tambah Resep', 'form', 'resep');
?>
        <section class="page narrow-3xl with-savebar" data-page="form">
          <a class="btn btn-ghost back" href="<?= e($batal) ?>"><i data-lucide="arrow-left"></i>Kembali</a>
          <h1 class="title"><?= $edit ? 'Edit Resep' : 'Tambah Resep Baru' ?></h1>
          <p class="muted">Tulis resep seperti sedang menceritakannya ke cucu.</p>

          <form method="post" action="proses/<?= $edit ? 'resep_ubah.php' : 'resep_tambah.php' ?>" enctype="multipart/form-data" id="recipe-form" class="stack-lg" novalidate>
            <?= csrf_field() ?>
            <?php if ($edit): ?><input type="hidden" name="id" value="<?= $resep['id'] ?>" /><?php endif; ?>
            <input type="hidden" name="MAX_FILE_SIZE" value="<?= FOTO_MAKS_BYTE ?>" />

            <label class="dropzone" id="dropzone">
              <img id="dropzone-img" alt="Foto resep" src="<?= $edit ? e($resep['foto']) : '' ?>"<?= $edit ? '' : ' hidden' ?> />
              <span class="dropzone-text" id="dropzone-text"<?= $edit ? ' hidden' : '' ?>>
                <i data-lucide="image-plus"></i>
                <span class="block"><strong>Seret foto ke sini atau klik untuk memilih</strong></span>
                <span class="block small muted">JPG, PNG, atau WEBP maks. 2 MB, rasio 4:3 paling bagus</span>
              </span>
              <input type="file" name="foto" id="photo-input" accept="image/jpeg,image/png,image/webp" class="sr-only" />
            </label>
            <?php if ($edit): ?><p class="small muted form-hint">Klik foto untuk menggantinya. Biarkan bila tidak ingin mengganti foto.</p><?php endif; ?>

            <section class="panel form-card">
              <h2 class="heading">Informasi Dasar</h2>
              <label class="field">
                <span>Judul resep<?php if ($edit): ?> <i data-lucide="lock" class="title-lock"></i><?php endif; ?></span>
                <?php if ($edit): ?>
                  <input value="<?= e($v['judul']) ?>" readonly aria-readonly="true" />
                  <small class="hint">Nama resep tidak dapat diubah. Bagian lain tetap bisa diperbarui.</small>
                <?php else: ?>
                  <input name="judul" maxlength="<?= JUDUL_MAKS ?>" placeholder="mis. Sayur Lodeh Mbah Uti" value="<?= e($v['judul']) ?>" required data-required="Judul resep wajib diisi" />
                  <small class="hint">Periksa kembali nama resep. Nama tidak dapat diubah setelah disimpan.</small>
                <?php endif; ?>
              </label>
              <label class="field">
                <span>Deskripsi singkat</span>
                <textarea name="deskripsi" rows="2" placeholder="Gurih, berkuah santan, cocok untuk makan siang."><?= e($v['deskripsi']) ?></textarea>
              </label>
              <div class="two-cols">
                <label class="field"><span>Kategori</span>
                  <select name="kategori_id">
                    <?php foreach ($kategori as $k): ?>
                      <option value="<?= $k['id'] ?>"<?= (int) $v['kategori_id'] === $k['id'] ? ' selected' : '' ?>><?= e($k['nama']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
                <label class="field">
                  <span>Tingkat kesulitan</span>
                  <select name="tingkat_kesulitan">
                    <?php foreach (TINGKAT_KESULITAN as $t): ?><option<?= $t === $v['tingkat_kesulitan'] ? ' selected' : '' ?>><?= $t ?></option><?php endforeach; ?>
                  </select>
                </label>
                <div class="field">
                  <span>Waktu masak (menit)</span>
                  <div class="stepper" data-step="5"><button type="button" data-dir="-1" aria-label="Kurangi waktu"><i data-lucide="minus"></i></button><input type="number" name="waktu_masak" min="1" max="<?= WAKTU_MASAK_MAKS ?>" value="<?= (int) $v['waktu_masak'] ?>" aria-label="Waktu masak (menit)" /><button type="button" data-dir="1" aria-label="Tambah waktu"><i data-lucide="plus"></i></button></div>
                </div>
                <div class="field">
                  <span>Porsi</span>
                  <div class="stepper" data-step="1"><button type="button" data-dir="-1" aria-label="Kurangi porsi"><i data-lucide="minus"></i></button><input type="number" name="porsi" min="1" max="<?= PORSI_MAKS ?>" value="<?= (int) $v['porsi'] ?>" aria-label="Porsi" /><button type="button" data-dir="1" aria-label="Tambah porsi"><i data-lucide="plus"></i></button></div>
                </div>
              </div>
            </section>

            <section class="panel form-card">
              <h2 class="heading">Asal &amp; Kenangan</h2>
              <label class="field">
                <span>Asal resep</span>
                <input name="asal" maxlength="100" placeholder="mis. Nenek Ratna" value="<?= e($v['asal']) ?>" />
                <small class="hint">Siapa yang pertama kali memasak resep ini? Kosongkan untuk memakai nama Anda.</small>
              </label>
              <label class="field">
                <span>Cerita / kenangan</span>
                <textarea name="cerita" rows="3" placeholder="Ceritakan kapan resep ini biasa dimasak…"><?= e($v['cerita']) ?></textarea>
              </label>
            </section>

            <section class="panel form-card" id="ingredients-card">
              <h2 class="heading">Bahan-bahan</h2>
              <p class="error" data-error="ingredients"></p>
              <div id="ingredient-rows" class="stack-sm" data-next-index="<?= count($v['bahan']) ?>">
                <?php foreach (array_values($v['bahan']) as $i => $b): ?><?= baris_bahan($i, $b) ?><?php endforeach; ?>
              </div>
              <button type="button" class="btn btn-secondary dashed" id="add-ingredient"><i data-lucide="plus"></i>Tambah bahan</button>
            </section>

            <section class="panel form-card" id="steps-card">
              <h2 class="heading">Langkah Memasak</h2>
              <p class="error" data-error="steps"></p>
              <div id="step-rows" class="stack-sm">
                <?php foreach ($v['langkah'] as $langkah): ?><?= baris_langkah((string) $langkah) ?><?php endforeach; ?>
              </div>
              <button type="button" class="btn btn-secondary dashed" id="add-step"><i data-lucide="plus"></i>Tambah langkah</button>
            </section>

            <section class="panel form-card">
              <h2 class="heading with-icon"><i data-lucide="share-2" class="primary"></i>Bagikan ke grup</h2>
              <?php if ($grupSaya): ?>
                <p class="small muted">Anggota grup yang dipilih dapat melihat resep ini, menyimpannya sebagai favorit, dan memasukkannya ke menu mereka. Hanya Anda yang dapat mengubah atau menghapusnya.</p>
                <div class="check-options">
                  <?php foreach ($grupSaya as $g): ?>
                    <label class="check-option">
                      <input type="checkbox" name="grup[]" value="<?= $g['id'] ?>"<?= in_array($g['id'], array_map('intval', (array) $v['grup']), true) ? ' checked' : '' ?> />
                      <span><strong><?= e($g['nama']) ?></strong><small class="muted"><?= $g['jumlah_anggota'] ?> orang</small></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <p class="small muted">Anda belum bergabung ke grup. Resep ini akan tersimpan sebagai resep pribadi. <a class="link" href="grup.php">Buat atau gabung grup</a> untuk berbagi resep.</p>
              <?php endif; ?>
            </section>
          </form>

          <div class="savebar">
            <div class="savebar-inner">
              <a class="btn btn-secondary" href="<?= e($batal) ?>">Batal</a>
              <button type="submit" form="recipe-form" class="btn btn-primary"><i data-lucide="check"></i>Simpan Resep</button>
            </div>
          </div>
        </section>
<?php
ob_start();
?>
    <template id="tpl-ingredient-row"><?= baris_bahan('__INDEX__', ['nama' => '', 'jumlah' => 1, 'satuan' => 'gram', 'kelompok' => 'Bumbu']) ?></template>
    <template id="tpl-step-row"><?= baris_langkah('') ?></template>
<?php tampil_akhir((string) ob_get_clean()); ?>
