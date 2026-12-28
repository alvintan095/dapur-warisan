<?php
/**
 * Profil & pengaturan: ubah nama/email, ubah kata sandi lewat verifikasi email, mode gelap, keluar.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/includes/layout.php';

require_login(PAGE_LOGIN);

$jumlahGrup = count(ambil_grup_saya($koneksi, current_user_id()));

tampil_awal('Profil', 'profil');
?>
        <section class="page narrow-2xl" data-page="profil">
          <h1 class="title">Profil &amp; Pengaturan</h1>

          <section class="panel profile-card">
            <?= avatar(current_user_nama(), 'avatar-lg') ?>
            <div>
              <p class="heading"><?= e(current_user_nama()) ?></p>
              <p class="muted"><?= e(current_user_email()) ?> · <?= $jumlahGrup ? $jumlahGrup . ' grup' : 'belum bergabung ke grup' ?></p>
            </div>
          </section>

          <form method="post" action="proses/profil_ubah.php" class="panel form-card">
            <?= csrf_field() ?>
            <h2 class="heading with-icon"><i data-lucide="user-round" class="primary"></i>Edit Profil</h2>
            <div class="two-cols">
              <label class="field"><span>Nama</span><input name="nama" maxlength="100" value="<?= e(current_user_nama()) ?>" required /></label>
              <label class="field"><span>Email</span><input name="email" type="email" maxlength="191" value="<?= e(current_user_email()) ?>" required /></label>
            </div>
            <div><button type="submit" class="btn btn-primary">Simpan Perubahan</button></div>
          </form>

          <form method="post" action="proses/sandi_minta.php" class="panel form-card">
            <?= csrf_field() ?>
            <input type="hidden" name="mode" value="profil" />
            <h2 class="heading with-icon"><i data-lucide="key-round" class="primary"></i>Kata Sandi</h2>
            <p class="muted">Demi keamanan, perubahan kata sandi dilakukan lewat verifikasi email. Kami akan mengirim tautan ke <strong class="ink"><?= e(current_user_email()) ?></strong>; tautan berlaku 30 menit.</p>
            <div><button type="submit" class="btn btn-secondary"><i data-lucide="mail"></i>Ubah Kata Sandi</button></div>
          </form>

          <section class="panel settings">
            <div class="setting-row">
              <i data-lucide="moon"></i><span id="dark-label">Mode gelap</span>
              <button type="button" class="switch" id="dark-switch" role="switch" aria-checked="false" aria-labelledby="dark-label"><span></span></button>
            </div>
            <a class="setting-row" href="grup.php"><i data-lucide="users"></i><span>Kelola grup</span><i data-lucide="chevron-right"></i></a>
            <form method="post" action="proses/auth_logout.php">
              <?= csrf_field() ?>
              <button type="submit" class="setting-row danger"><i data-lucide="log-out"></i>Keluar</button>
            </form>
          </section>
        </section>
<?php tampil_akhir(); ?>
