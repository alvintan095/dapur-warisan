<?php
/**
 * Lupa kata sandi: kirim tautan verifikasi ke email.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

$old = take_old();
tampil_auth_awal('Lupa Kata Sandi');
?>
          <a class="btn btn-ghost back" href="index.php"><i data-lucide="arrow-left"></i>Kembali ke halaman masuk</a>
          <h1 class="title">Lupa kata sandi?</h1>
          <p class="muted">Masukkan email akun Anda. Kami akan mengirim tautan verifikasi untuk membuat kata sandi baru. Tautan berlaku 30 menit.</p>

          <form method="post" action="proses/sandi_minta.php" class="stack form-top">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="lupa" />
            <label class="field">
              <span>Email</span>
              <input name="email" type="email" autocomplete="email" placeholder="nama@email.com" value="<?= e($old['email'] ?? (is_logged_in() ? current_user_email() : '')) ?>" required />
            </label>
            <button type="submit" class="btn btn-primary btn-block btn-lg"><i data-lucide="mail"></i>Kirim Tautan Verifikasi</button>
          </form>
<?php tampil_auth_akhir(); ?>
