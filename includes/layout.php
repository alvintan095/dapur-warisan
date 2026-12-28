<?php
/**
 * Kerangka halaman yang dirender server: <head>, navigasi (sidebar, topbar, bottom-nav),
 * notifikasi flash (toast), serta komponen bersama seperti kartu resep.
 */
declare(strict_types=1);

/* [id, berkas, ikon, label sidebar, label bawah] */
const MENU_NAVIGASI = [
    ['beranda', 'beranda.php', 'house', 'Beranda', 'Beranda'],
    ['resep', 'resep.php', 'book-open', 'Koleksi Resep', 'Resep'],
    ['favorit', 'favorit.php', 'heart', 'Resep Favorit', 'Favorit'],
    ['menu', 'menu.php', 'calendar-days', 'Menu Mingguan', 'Menu'],
    ['belanja', 'belanja.php', 'shopping-basket', 'Daftar Belanja', 'Belanja'],
    ['grup', 'grup.php', 'users', 'Grup', 'Grup'],
    ['profil', 'profil.php', 'user-round', 'Profil', 'Profil'],
];

function tampil_head(string $judul): void
{
    ?>
<!doctype html>
<html lang="id-ID">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?= e($judul) ?> — Dapur Warisan</title>
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,500;0,600;0,700;1,500&family=Nunito:wght@400;500;600;700;800&display=swap" />
    <link rel="stylesheet" href="style.css" />
    <script>
      if (localStorage.getItem('dapur-warisan-dark') === '1') document.documentElement.classList.add('dark');
    </script>
  </head>
<?php
}

/** Pembuka halaman aplikasi (setelah login). $navAktif: id menu yang disorot. */
function tampil_awal(string $judul, string $halaman, ?string $navAktif = null): void
{
    global $koneksi;
    $navAktif ??= $halaman;
    $GLOBALS['nav_aktif'] = $navAktif;
    $grupSaya = ambil_grup_saya($koneksi, current_user_id());
    tampil_head($judul);
    ?>
  <body data-page="<?= e($halaman) ?>">
    <div id="app" class="layout">
      <aside class="sidebar">
        <a class="brand" href="beranda.php"><span class="brand-mark"><i data-lucide="book-heart"></i></span>Dapur Warisan</a>
        <nav class="side-nav">
          <?php foreach (MENU_NAVIGASI as [$id, $berkas, $ikon, $label]): ?>
          <a class="nav-link<?= $id === $navAktif ? ' is-active' : '' ?>" href="<?= e($berkas) ?>"<?= $id === $navAktif ? ' aria-current="page"' : '' ?>><i data-lucide="<?= e($ikon) ?>"></i><?= e($label) ?></a>
          <?php endforeach; ?>
        </nav>
        <a class="family-box" href="grup.php">
          <p class="family-name"><?= $grupSaya ? 'Grup Anda (' . count($grupSaya) . ')' : 'Belum bergabung ke grup' ?></p>
          <div class="avatar-group">
            <?php foreach (array_slice($grupSaya, 0, 4) as $g): ?>
              <?= avatar($g['nama'], 'avatar-sm') ?>
            <?php endforeach; ?>
            <?php if (count($grupSaya) > 4): ?><span class="avatar avatar-sm avatar-more">+<?= count($grupSaya) - 4 ?></span><?php endif; ?>
            <?php if (!$grupSaya): ?><span class="small primary">Buat atau gabung grup</span><?php endif; ?>
          </div>
        </a>
      </aside>

      <header class="topbar">
        <div class="topbar-inner">
          <span class="brand-small"><i data-lucide="book-heart"></i>Dapur Warisan</span>
          <a class="search-pill" href="resep.php"><i data-lucide="search"></i><span>Cari resep…</span></a>
          <a class="profile-button" href="profil.php" aria-label="Profil"><?= avatar(current_user_nama()) ?></a>
        </div>
      </header>

      <main class="content">
<?php
}

/** Penutup halaman aplikasi. $tambahan: HTML dialog/template khusus halaman. */
function tampil_akhir(string $tambahan = ''): void
{
    $navAktif = $GLOBALS['nav_aktif'] ?? '';
    ?>
      </main>

      <nav class="bottom-nav">
        <?php foreach (MENU_NAVIGASI as [$id, $berkas, $ikon, , $label]): ?>
        <a href="<?= e($berkas) ?>"<?= $id === $navAktif ? ' class="is-active" aria-current="page"' : '' ?>><i data-lucide="<?= e($ikon) ?>"></i><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
    </div>
<?php
    tampil_toast();
    echo $tambahan;
    ?>
    <script src="lucide.min.js"></script>
    <script src="app.js"></script>
  </body>
</html>
<?php
}

/** Toast berisi pesan flash dari server (disembunyikan otomatis oleh app.js). */
function tampil_toast(): void
{
    $flash = get_flash();
    $error = $flash && $flash['tipe'] === 'error';
    ?>
    <div id="toast" class="toast<?= $error ? ' is-error' : '' ?>" role="<?= $error ? 'alert' : 'status' ?>"<?= $flash ? ' data-flash' : ' hidden' ?>>
      <?php if ($flash): ?>
        <i data-lucide="<?= $error ? 'circle-x' : 'circle-check' ?>"></i>
        <span><?php foreach ($flash['pesan'] as $i => $p): ?><?= $i ? '<br />' : '' ?><?= e($p) ?><?php endforeach; ?></span>
      <?php endif; ?>
    </div>
<?php
}

/** Kerangka halaman Masuk / Daftar / Lupa & Atur Kata Sandi (tanpa navigasi aplikasi). */
function tampil_auth_awal(string $judul): void
{
    tampil_head($judul);
    ?>
  <body data-page="auth">
    <div id="auth" class="auth">
      <aside class="auth-hero">
        <img src="https://images.unsplash.com/photo-1539755530862-00f623c00f52?w=1400&h=1050&fit=crop&auto=format" alt="Meja makan penuh hidangan rumahan Indonesia" />
        <div class="auth-hero-text">
          <div class="brand-text"><i data-lucide="book-heart" class="accent"></i> Dapur Warisan</div>
          <div>
            <p class="quote">Resep terbaik adalah yang diwariskan dengan cinta.</p>
            <p>Simpan resep, susun menu mingguan, dan bagikan resep ke grup keluarga maupun teman.</p>
          </div>
        </div>
      </aside>

      <main class="auth-panel">
        <div class="auth-box">
          <div class="brand-text mobile-only"><i data-lucide="book-heart" class="primary"></i> Dapur Warisan</div>
<?php
}

function tampil_auth_akhir(): void
{
    ?>
        </div>
      </main>
    </div>
<?php tampil_toast(); ?>
    <script src="lucide.min.js"></script>
    <script src="app.js"></script>
  </body>
</html>
<?php
}

/** Tombol favorit (formulir POST kecil). */
function tombol_favorit(array $r, string $kelas = ''): string
{
    $aktif = $r['favorit'];
    return '<form method="post" action="proses/favorit.php" class="fav-form ' . e($kelas) . '">'
        . csrf_field()
        . '<input type="hidden" name="resep_id" value="' . $r['id'] . '">'
        . '<input type="hidden" name="favorit" value="' . ($aktif ? '0' : '1') . '">'
        . '<input type="hidden" name="kembali" value="' . e(halaman_sekarang()) . '">'
        . '<button type="submit" class="fav-btn' . ($aktif ? ' is-on' : '') . '" aria-pressed="' . ($aktif ? 'true' : 'false') . '"'
        . ' aria-label="' . ($aktif ? 'Hapus dari favorit' : 'Tambah ke favorit') . '"><i data-lucide="heart"></i></button>'
        . '</form>';
}

/** Kartu resep untuk koleksi, favorit, beranda, dan halaman grup. */
function kartu_resep(array $r, bool $ringkas = false): string
{
    $pemilik = $r['milik_saya'] ? '' : '<span class="owner-badge"><i data-lucide="share-2"></i>' . e($r['pemilik']) . '</span>';
    $dari = basename((string) ($_SERVER['SCRIPT_NAME'] ?? '')) === 'favorit.php' ? '&amp;dari=favorit' : '';
    return '<article class="recipe-card' . ($ringkas ? ' compact' : '') . '">'
        . '<div class="recipe-photo">'
        . '<img loading="lazy" src="' . e($r['foto']) . '" alt="' . e($r['judul']) . '" />'
        . tombol_favorit($r)
        . (resep_warisan($r) ? '<span class="heirloom-badge">Resep Warisan</span>' : '')
        . '</div>'
        . '<div class="recipe-body">'
        . '<span class="tag">' . e($r['kategori']) . '</span>'
        . '<h3 class="recipe-title"><a class="stretched" href="detail.php?id=' . $r['id'] . $dari . '">' . e($r['judul']) . '</a></h3>'
        . '<div class="recipe-meta">'
        . '<span><i data-lucide="clock"></i>' . e(format_waktu($r['waktu'])) . '</span>'
        . '<span><i data-lucide="users"></i>' . $r['porsi'] . ' porsi</span>'
        . $pemilik
        . '</div></div></article>';
}
