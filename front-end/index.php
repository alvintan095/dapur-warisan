<?php
/**
 * Halaman Masuk / Daftar (konsep Opsi B: satu aktor, tanpa kode keluarga atau peran).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

if (is_logged_in()) {
    redirect(tujuan_setelah_masuk());
}

$old = take_old();
$tab = ($old['form'] ?? get_string('tab')) === 'daftar' ? 'daftar' : 'masuk';
$grupTujuan = isset($_SESSION['gabung_kode']) ? grup_dari_kode($koneksi, (string) $_SESSION['gabung_kode']) : null;

tampil_auth_awal($tab === 'daftar' ? 'Daftar' : 'Masuk');
?>
          <h1 id="auth-title" class="title" data-masuk="Selamat datang kembali" data-daftar="Buat akun baru"><?= $tab === 'daftar' ? 'Buat akun baru' : 'Selamat datang kembali' ?></h1>
          <p id="auth-subtitle" class="muted" data-masuk="Masuk untuk melihat resep dan menu Anda." data-daftar="Cukup nama, email, dan kata sandi."><?= $tab === 'daftar' ? 'Cukup nama, email, dan kata sandi.' : 'Masuk untuk melihat resep dan menu Anda.' ?></p>

          <?php if ($grupTujuan): ?>
            <p class="notice"><i data-lucide="users"></i><span>Masuk atau daftar untuk bergabung ke grup <strong><?= e($grupTujuan['nama']) ?></strong>.</span></p>
          <?php endif; ?>

          <div class="tabs" role="tablist">
            <button type="button" class="tab<?= $tab === 'masuk' ? ' is-active' : '' ?>" data-tab="masuk" role="tab" aria-selected="<?= $tab === 'masuk' ? 'true' : 'false' ?>">Masuk</button>
            <button type="button" class="tab<?= $tab === 'daftar' ? ' is-active' : '' ?>" data-tab="daftar" role="tab" aria-selected="<?= $tab === 'daftar' ? 'true' : 'false' ?>">Daftar</button>
          </div>

          <form method="post" action="proses/auth_login.php" class="stack auth-pane" data-pane="masuk"<?= $tab === 'masuk' ? '' : ' hidden' ?>>
            <?= csrf_field() ?>
            <label class="field">
              <span>Email</span>
              <input name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= e(($old['form'] ?? '') === 'masuk' ? ($old['email'] ?? '') : '') ?>" required />
            </label>
            <label class="field">
              <span>Kata sandi</span>
              <span class="input-with-button">
                <input name="password" type="password" autocomplete="current-password" placeholder="Kata sandi Anda" required />
                <button type="button" class="icon-only" data-toggle-password aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
              </span>
            </label>
            <div class="right"><a class="link" href="lupa-sandi.php">Lupa kata sandi?</a></div>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
          </form>

          <form method="post" action="proses/auth_daftar.php" class="stack auth-pane" data-pane="daftar"<?= $tab === 'daftar' ? '' : ' hidden' ?>>
            <?= csrf_field() ?>
            <label class="field">
              <span>Nama lengkap</span>
              <input name="nama" autocomplete="name" maxlength="100" placeholder="Nama Anda" value="<?= e(($old['form'] ?? '') === 'daftar' ? ($old['nama'] ?? '') : '') ?>" required />
            </label>
            <label class="field">
              <span>Email</span>
              <input name="email" type="email" autocomplete="email" maxlength="191" placeholder="nama@email.com" value="<?= e(($old['form'] ?? '') === 'daftar' ? ($old['email'] ?? '') : '') ?>" required />
            </label>
            <label class="field">
              <span>Kata sandi</span>
              <span class="input-with-button">
                <input name="password" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN ?>" placeholder="Minimal <?= PASSWORD_MIN ?> karakter" required />
                <button type="button" class="icon-only" data-toggle-password aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
              </span>
            </label>
            <button type="submit" class="btn btn-primary btn-block btn-lg">Daftar</button>
          </form>
<?php tampil_auth_akhir(); ?>
