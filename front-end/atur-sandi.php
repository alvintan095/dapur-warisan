<?php
/**
 * Atur kata sandi baru dari tautan verifikasi email (?token=...).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/sandi.php';
require_once __DIR__ . '/includes/layout.php';

// Token tidak boleh bocor ke situs lain lewat header Referer
header('Referrer-Policy: no-referrer');

$token = get_string('token');
$data = cari_token_sandi($koneksi, $token);

tampil_auth_awal('Atur Kata Sandi');
?>
<?php if (!$data): ?>
          <span class="empty-icon"><i data-lucide="link-2-off"></i></span>
          <h1 class="title">Tautan tidak berlaku</h1>
          <p class="muted">Tautan tidak valid atau sudah kedaluwarsa. Silakan minta tautan baru.</p>
          <div class="stack form-top">
            <a class="btn btn-primary btn-block btn-lg" href="lupa-sandi.php"><i data-lucide="mail"></i>Minta Tautan Baru</a>
            <a class="btn btn-ghost btn-block" href="index.php">Kembali ke halaman masuk</a>
          </div>
<?php else: ?>
          <h1 class="title">Buat kata sandi baru</h1>
          <p class="muted">Untuk akun <strong class="ink"><?= e($data['email']) ?></strong>.</p>

          <form method="post" action="proses/sandi_atur.php" class="stack form-top">
            <?= csrf_field() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>" />
            <label class="field">
              <span>Kata sandi baru</span>
              <span class="input-with-button">
                <input name="password" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN ?>" placeholder="Minimal <?= PASSWORD_MIN ?> karakter" required />
                <button type="button" class="icon-only" data-toggle-password aria-label="Tampilkan kata sandi"><i data-lucide="eye"></i></button>
              </span>
            </label>
            <label class="field">
              <span>Ulangi kata sandi baru</span>
              <input name="password_ulang" type="password" autocomplete="new-password" minlength="<?= PASSWORD_MIN ?>" required />
            </label>
            <button type="submit" class="btn btn-primary btn-block btn-lg"><i data-lucide="key-round"></i>Simpan Kata Sandi</button>
          </form>
<?php endif; ?>
<?php tampil_auth_akhir(); ?>
