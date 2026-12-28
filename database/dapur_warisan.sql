-- =========================================================
-- Dapur Warisan — Skema Database (MySQL 8 / MariaDB 10.4+)
-- Impor melalui phpMyAdmin: tab "Import" -> pilih file ini -> "Go"
-- PERINGATAN: file ini menghapus lalu membuat ulang seluruh tabel.
--
-- Seluruh nama tabel & atribut berbahasa Indonesia.
-- Satu aktor: Pengguna. Resep, kategori, dan menu milik masing-masing
-- pengguna; resep dapat dibagikan ke grup buatan pengguna.
-- =========================================================

CREATE DATABASE IF NOT EXISTS `dapur_warisan`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `dapur_warisan`;

SET NAMES utf8mb4;
SET time_zone = '+07:00';

SET FOREIGN_KEY_CHECKS = 0;
-- Tabel versi lama (nama berbahasa Inggris) ikut dihapus bila masih ada
DROP TABLE IF EXISTS `password_resets`, `grup_anggota`, `invitations`, `activities`, `meal_plans`,
  `favorites`, `recipe_ingredients`, `recipes`, `categories`, `users`, `families`;
DROP TABLE IF EXISTS `aktivitas_grup`, `menu_mingguan`, `favorit_resep`, `resep_grup`, `langkah_resep`,
  `bahan_resep`, `resep`, `kategori_resep`, `anggota_grup`, `grup`, `reset_kata_sandi`, `pengguna`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------
-- pengguna: akun pengguna (satu aktor, tanpa peran)
-- ---------------------------------------------------------
CREATE TABLE `pengguna` (
  `id_pengguna`         INT NOT NULL AUTO_INCREMENT,
  `nama`                VARCHAR(100) NOT NULL,
  `email`               VARCHAR(191) NOT NULL,
  `kata_sandi`          VARCHAR(255) NOT NULL COMMENT 'hash dari password_hash()',
  `sandi_diubah_pada`   DATETIME NULL DEFAULT NULL COMMENT 'sesi yang masuk sebelum waktu ini tidak berlaku',
  `terakhir_masuk_pada` DATETIME NULL DEFAULT NULL,
  `dibuat_pada`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengguna`),
  UNIQUE KEY `uq_pengguna_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- reset_kata_sandi: token verifikasi email untuk mengatur kata sandi
-- (yang disimpan hanya hash SHA-256 dari token)
-- ---------------------------------------------------------
CREATE TABLE `reset_kata_sandi` (
  `id_reset`         INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`      INT NOT NULL,
  `hash_token`       CHAR(64) NOT NULL,
  `kedaluwarsa_pada` DATETIME NOT NULL,
  `dipakai_pada`     DATETIME NULL DEFAULT NULL,
  `dibuat_pada`      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reset`),
  UNIQUE KEY `uq_reset_token` (`hash_token`),
  KEY `idx_reset_pengguna` (`id_pengguna`, `dibuat_pada`),
  CONSTRAINT `fk_reset_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- grup: grup berbagi resep yang dibuat pengguna (bisa lebih dari satu)
-- ---------------------------------------------------------
CREATE TABLE `grup` (
  `id_grup`       INT NOT NULL AUTO_INCREMENT,
  `nama_grup`     VARCHAR(100) NOT NULL,
  `id_pembuat`    INT NOT NULL COMMENT 'pengguna yang membuat grup',
  `kode_undangan` CHAR(8) NOT NULL,
  `dibuat_pada`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_grup`),
  UNIQUE KEY `uq_grup_kode` (`kode_undangan`),
  KEY `idx_grup_pembuat` (`id_pembuat`),
  CONSTRAINT `fk_grup_pembuat` FOREIGN KEY (`id_pembuat`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- anggota_grup: keanggotaan grup (pembuat juga tercatat sebagai anggota)
-- ---------------------------------------------------------
CREATE TABLE `anggota_grup` (
  `id_grup`        INT NOT NULL,
  `id_pengguna`    INT NOT NULL,
  `bergabung_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_grup`, `id_pengguna`),
  KEY `idx_anggota_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_anggota_grup` FOREIGN KEY (`id_grup`)
    REFERENCES `grup` (`id_grup`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_anggota_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- kategori_resep: kategori menu milik tiap pengguna
-- ---------------------------------------------------------
CREATE TABLE `kategori_resep` (
  `id_kategori`   INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`   INT NOT NULL,
  `nama_kategori` VARCHAR(50) NOT NULL,
  `urutan`        SMALLINT NOT NULL DEFAULT 0,
  `dibuat_pada`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_kategori`),
  UNIQUE KEY `uq_kategori_pengguna_nama` (`id_pengguna`, `nama_kategori`),
  CONSTRAINT `fk_kategori_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- resep: resep milik pengguna
--   nama_resep tidak dapat diubah setelah disimpan & unik per pemilik (Revisi 2)
--   favorit  = tanda favorit dari pemilik resep sendiri
--              (favorit atas resep orang lain yang dibagikan lewat grup ada di favorit_resep)
-- ---------------------------------------------------------
CREATE TABLE `resep` (
  `id_resep`          INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`       INT NOT NULL COMMENT 'pemilik resep',
  `id_kategori`       INT NOT NULL,
  `nama_resep`        VARCHAR(150) NOT NULL COMMENT 'tidak dapat diubah setelah disimpan',
  `deskripsi`         TEXT NULL,
  `porsi`             INT NOT NULL,
  `waktu_menit`       INT NOT NULL COMMENT 'waktu memasak dalam menit',
  `favorit`           BOOLEAN NOT NULL DEFAULT FALSE,
  `tingkat_kesulitan` ENUM('Mudah','Sedang','Sulit') NOT NULL DEFAULT 'Mudah',
  `asal`              VARCHAR(100) NULL COMMENT 'asal resep, mis. Nenek Ratna',
  `cerita`            TEXT NULL,
  `foto`              VARCHAR(500) NULL COMMENT 'nama file di assets/uploads/resep/ atau URL gambar',
  `dibuat_pada`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_resep`),
  UNIQUE KEY `uq_resep_pengguna_nama` (`id_pengguna`, `nama_resep`),
  KEY `idx_resep_kategori` (`id_kategori`),
  CONSTRAINT `fk_resep_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_resep_kategori` FOREIGN KEY (`id_kategori`)
    REFERENCES `kategori_resep` (`id_kategori`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `chk_resep_porsi` CHECK (`porsi` BETWEEN 1 AND 100),
  CONSTRAINT `chk_resep_waktu` CHECK (`waktu_menit` BETWEEN 1 AND 1440)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- bahan_resep: bahan resep (dipakai daftar belanja & hitung biaya)
-- ---------------------------------------------------------
CREATE TABLE `bahan_resep` (
  `id_bahan`   INT NOT NULL AUTO_INCREMENT,
  `id_resep`   INT NOT NULL,
  `nama_bahan` VARCHAR(100) NOT NULL,
  `jumlah`     DECIMAL(8,2) NOT NULL DEFAULT 0,
  `satuan`     VARCHAR(20) NOT NULL DEFAULT '',
  `kelompok`   ENUM('Sayur','Daging','Bumbu','Lainnya') NOT NULL DEFAULT 'Lainnya' COMMENT 'kelompok di daftar belanja',
  `urutan`     SMALLINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_bahan`),
  KEY `idx_bahan_resep` (`id_resep`, `urutan`),
  CONSTRAINT `fk_bahan_resep` FOREIGN KEY (`id_resep`)
    REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_bahan_jumlah` CHECK (`jumlah` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- langkah_resep: langkah memasak berurutan
-- ---------------------------------------------------------
CREATE TABLE `langkah_resep` (
  `id_langkah` INT NOT NULL AUTO_INCREMENT,
  `id_resep`   INT NOT NULL,
  `nomor_urut` INT NOT NULL,
  `instruksi`  TEXT NOT NULL,
  PRIMARY KEY (`id_langkah`),
  UNIQUE KEY `uq_langkah_urut` (`id_resep`, `nomor_urut`),
  CONSTRAINT `fk_langkah_resep` FOREIGN KEY (`id_resep`)
    REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_langkah_urut` CHECK (`nomor_urut` >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- resep_grup: resep yang dibagikan pemiliknya ke grup
-- ---------------------------------------------------------
CREATE TABLE `resep_grup` (
  `id_resep`       INT NOT NULL,
  `id_grup`        INT NOT NULL,
  `dibagikan_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_resep`, `id_grup`),
  KEY `idx_resep_grup_grup` (`id_grup`),
  CONSTRAINT `fk_rg_resep` FOREIGN KEY (`id_resep`)
    REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rg_grup` FOREIGN KEY (`id_grup`)
    REFERENCES `grup` (`id_grup`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- favorit_resep: favorit pengguna atas resep orang lain yang dibagikan lewat grup
-- (favorit atas resep milik sendiri disimpan di resep.favorit)
-- ---------------------------------------------------------
CREATE TABLE `favorit_resep` (
  `id_pengguna` INT NOT NULL,
  `id_resep`    INT NOT NULL,
  `dibuat_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pengguna`, `id_resep`),
  KEY `idx_favorit_resep` (`id_resep`),
  CONSTRAINT `fk_favorit_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_favorit_resep` FOREIGN KEY (`id_resep`)
    REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- menu_mingguan: menu pribadi per tanggal (beberapa hidangan per waktu makan)
-- ---------------------------------------------------------
CREATE TABLE `menu_mingguan` (
  `id_menu`         INT NOT NULL AUTO_INCREMENT,
  `id_pengguna`     INT NOT NULL,
  `id_resep`        INT NOT NULL,
  `tanggal`         DATE NOT NULL,
  `waktu_makan`     ENUM('Sarapan','Makan Siang','Makan Malam') NOT NULL,
  `jenis_hidangan`  ENUM('Utama','Camilan','Minuman','Penutup') NOT NULL DEFAULT 'Utama',
  `dibuat_pada`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `diperbarui_pada` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_menu`),
  UNIQUE KEY `uq_menu_slot` (`id_pengguna`, `tanggal`, `waktu_makan`, `jenis_hidangan`),
  KEY `idx_menu_resep` (`id_resep`),
  CONSTRAINT `fk_menu_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_menu_resep` FOREIGN KEY (`id_resep`)
    REFERENCES `resep` (`id_resep`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------
-- aktivitas_grup: log aktivitas per grup
-- ---------------------------------------------------------
CREATE TABLE `aktivitas_grup` (
  `id_aktivitas` INT NOT NULL AUTO_INCREMENT,
  `id_grup`      INT NOT NULL,
  `id_pengguna`  INT NULL,
  `nama_pelaku`  VARCHAR(100) NOT NULL,
  `aksi`         VARCHAR(50) NOT NULL,
  `objek`        VARCHAR(150) NOT NULL DEFAULT '',
  `dibuat_pada`  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_aktivitas`),
  KEY `idx_aktivitas_grup` (`id_grup`, `dibuat_pada`),
  KEY `idx_aktivitas_pengguna` (`id_pengguna`),
  CONSTRAINT `fk_aktivitas_grup` FOREIGN KEY (`id_grup`)
    REFERENCES `grup` (`id_grup`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_aktivitas_pengguna` FOREIGN KEY (`id_pengguna`)
    REFERENCES `pengguna` (`id_pengguna`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================
-- DATA CONTOH
-- =========================================================
-- Akun demo — kata sandi semua akun: DapurWarisan123
-- (ganti atau hapus sebelum aplikasi dipublikasikan)
INSERT INTO `pengguna` (`id_pengguna`, `nama`, `email`, `kata_sandi`) VALUES
  (1, 'Ayah Budi',   'budi@keluarga.id',  '$2y$10$RQMwZEjaRuuQETcALHMMpOrSgWKI8rRSh81jRSFXH7b56KMkyu8Ci'),
  (2, 'Ibu Sari',    'sari@keluarga.id',  '$2y$10$RQMwZEjaRuuQETcALHMMpOrSgWKI8rRSh81jRSFXH7b56KMkyu8Ci'),
  (3, 'Nenek Ratna', 'ratna@keluarga.id', '$2y$10$RQMwZEjaRuuQETcALHMMpOrSgWKI8rRSh81jRSFXH7b56KMkyu8Ci');

-- Kategori bawaan untuk tiap akun
INSERT INTO `kategori_resep` (`id_kategori`, `id_pengguna`, `nama_kategori`, `urutan`) VALUES
  (1, 1, 'Sarapan', 1),
  (2, 1, 'Makan Siang', 2),
  (3, 1, 'Makan Malam', 3),
  (4, 1, 'Camilan', 4),
  (5, 1, 'Minuman', 5),
  (6, 1, 'Hidangan Penutup', 6),
  (7, 1, 'Hari Raya', 7),
  (8, 2, 'Sarapan', 1),
  (9, 2, 'Makan Siang', 2),
  (10, 2, 'Makan Malam', 3),
  (11, 2, 'Camilan', 4),
  (12, 2, 'Minuman', 5),
  (13, 2, 'Hidangan Penutup', 6),
  (14, 2, 'Hari Raya', 7),
  (15, 3, 'Sarapan', 1),
  (16, 3, 'Makan Siang', 2),
  (17, 3, 'Makan Malam', 3),
  (18, 3, 'Camilan', 4),
  (19, 3, 'Minuman', 5),
  (20, 3, 'Hidangan Penutup', 6),
  (21, 3, 'Hari Raya', 7);

INSERT INTO `resep` (`id_resep`, `id_pengguna`, `id_kategori`, `nama_resep`, `deskripsi`, `porsi`, `waktu_menit`, `favorit`, `tingkat_kesulitan`, `asal`, `cerita`, `foto`) VALUES
  (1, 3, 21, 'Rendang Daging Padang', 'Rendang kering yang dimasak perlahan sampai bumbunya meresap dan berwarna cokelat gelap.', 6, 240, FALSE, 'Sulit', 'Nenek Ratna', 'Nenek selalu memasak rendang ini dua hari sebelum Lebaran. Kuncinya sabar — jangan berhenti mengaduk.', 'https://images.unsplash.com/photo-1677921755291-c39158477b8e?w=800&h=600&fit=crop&auto=format'),
  (2, 1, 1, 'Nasi Goreng Kampung', 'Nasi goreng terasi dengan telur ceplok dan kerupuk.', 2, 20, FALSE, 'Mudah', 'Ayah Budi', 'Menu andalan Ayah setiap Sabtu pagi — pakai nasi sisa semalam supaya tidak lembek.', 'https://images.unsplash.com/photo-1680674774705-90b4904b3a7f?w=800&h=600&fit=crop&auto=format'),
  (3, 2, 8, 'Bubur Ayam Kuah Kuning', 'Bubur nasi lembut dengan suwiran ayam, kacang kedelai goreng, seledri, dan siraman kuah kaldu kuning gurih.', 4, 45, FALSE, 'Mudah', 'Ibu Sari', 'Sarapan hangat favorit keluarga saat pagi hujan atau ketika ada yang sedang kurang enak badan.', 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=800&h=600&fit=crop&auto=format'),
  (4, 2, 8, 'Telur Dadar Daun Bawang', 'Telur dadar rumahan yang tebal, wangi daun bawang, dan garing di bagian pinggirnya.', 3, 15, FALSE, 'Mudah', 'Ibu Sari', 'Lauk penyelamat di pagi hari yang sibuk sebelum berangkat sekolah dan kerja.', 'https://images.unsplash.com/photo-1525351484163-7529414344d8?w=800&h=600&fit=crop&auto=format'),
  (5, 3, 15, 'Soto Ayam Kuah Bening', 'Soto ayam segar dengan soun, tauge, telur rebus, suwiran ayam, dan perasan jeruk nipis.', 5, 60, FALSE, 'Sedang', 'Nenek Ratna', 'Resep turun-temurun Nenek Ratna yang kuahnya selalu bening namun kaya rempah serai dan daun jeruk.', 'https://images.unsplash.com/photo-1666239308347-4292ea2ff777?w=800&h=600&fit=crop&auto=format'),
  (6, 2, 9, 'Ayam Goreng Ungkep Bumbu Kuning', 'Ayam ungkep rempah kunyit dan ketumbar yang digoreng garing di luar namun tetap empuk di dalam.', 4, 45, FALSE, 'Mudah', 'Ibu Sari', 'Menu favorit anak-anak setiap pulang sekolah, selalu habis bersama nasi hangat dan sambal tomat.', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=800&h=600&fit=crop&auto=format'),
  (7, 3, 16, 'Sayur Sop Ayam Rumahan', 'Sup bening hangat berisi potongan ayam, wortel, kentang, buncis, kol, dan taburan bawang goreng.', 4, 30, FALSE, 'Mudah', 'Nenek Ratna', 'Masakan kuah paling nyaman di perut yang hampir setiap minggu hadir di meja makan keluarga.', 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=800&h=600&fit=crop&auto=format'),
  (8, 1, 2, 'Tempe Orek Kecap Manis', 'Potongan tempe goreng yang dimasak bersama bawang, cabai iris, lengkuas, dan kecap manis legit.', 4, 20, FALSE, 'Mudah', 'Ayah Budi', 'Lauk sederhana yang tidak pernah gagal bikin nambah nasi, enak disimpan sampai sore.', 'https://images.unsplash.com/photo-1539755530862-00f623c00f52?w=800&h=600&fit=crop&auto=format'),
  (9, 2, 9, 'Tumis Kangkung Bawang Putih', 'Cah kangkung segar yang dimasak cepat di atas api besar dengan bawang putih, cabai, dan saus tiram.', 3, 15, FALSE, 'Mudah', 'Ibu Sari', 'Rahasia Ibu supaya kangkung tetap hijau cerah dan renyah adalah memasaknya tidak lebih dari dua menit.', 'https://images.unsplash.com/photo-1512621776951-a57141f2eefd?w=800&h=600&fit=crop&auto=format'),
  (10, 1, 3, 'Mie Goreng Jawa Spesial', 'Mie telur goreng bumbu kemiri dan bawang putih dengan campuran telur orak-arik, bakso, serta sawi hijau.', 3, 20, TRUE, 'Mudah', 'Ayah Budi', 'Hidangan malam minggu paling ditunggu di rumah karena aromanya langsung memenuhi seluruh dapur.', 'https://images.unsplash.com/photo-1585032226651-759b368d7246?w=800&h=600&fit=crop&auto=format'),
  (11, 1, 3, 'Sate Ayam Bumbu Kacang', 'Sate daging ayam bakar yang empuk dengan siraman saus kacang tanah lembut, kecap manis, dan acar bawang.', 4, 45, TRUE, 'Sedang', 'Ayah Budi', 'Setiap acara kumpul malam keluarga, Ayah dan anak-anak selalu kompak membakar sate ini di teras rumah.', 'https://images.unsplash.com/photo-1529692236671-f1f6cf9683ba?w=800&h=600&fit=crop&auto=format'),
  (12, 2, 10, 'Bakso Sapi Kuah Kaldu Hangat', 'Bakso daging sapi kenyal dengan kuah kaldu bawang putih yang gurih, dilengkapi bihun, sawi, dan seledri.', 4, 40, FALSE, 'Mudah', 'Ibu Sari', 'Makanan sejuta umat yang selalu dirindukan saat malam dingin — kuahnya dibuat dari rebusan tulang sapi asli.', 'https://images.unsplash.com/photo-1547592166-23ac45744acd?w=800&h=600&fit=crop&auto=format'),
  (13, 2, 10, 'Ayam Kecap Mentega Rumahan', 'Potongan ayam goreng yang dimasak dalam saus kecap manis, mentega, dan irisan bawang bombay yang harum.', 4, 35, FALSE, 'Mudah', 'Ibu Sari', 'Menu makan malam favorit seluruh anggota keluarga karena rasanya manis gurih dan tidak pedas.', 'https://images.unsplash.com/photo-1626082927389-6cd097cdc6ec?w=800&h=600&fit=crop&auto=format'),
  (14, 3, 18, 'Bakwan Sayur Renyah', 'Gorengan sayur kol, wortel, dan tauge dengan adonan tepung berbumbu yang garing di luar dan lembut di dalam.', 5, 25, FALSE, 'Mudah', 'Nenek Ratna', 'Camilan sore wajib di rumah Nenek, paling nikmat disantap hangat sambil menggigit cabai rawit hijau.', 'https://images.unsplash.com/photo-1666239308347-4292ea2ff777?w=800&h=600&fit=crop&auto=format'),
  (15, 3, 18, 'Pisang Goreng Kepok Krispi', 'Pisang kepok matang yang manis berbalut tepung renyah beraroma vanili dan sedikit wijen.', 4, 20, FALSE, 'Mudah', 'Nenek Ratna', 'Teman setia minum teh dan kopi sore hari sambil berbincang di ruang keluarga.', 'https://images.unsplash.com/photo-1525351484163-7529414344d8?w=800&h=600&fit=crop&auto=format'),
  (16, 1, 4, 'Martabak Telur Kulit Lumpia', 'Martabak telur praktis dengan kulit lumpia yang renyah dan isian telur daun bawang berbumbu gurih.', 4, 25, FALSE, 'Mudah', 'Ayah Budi', 'Jajanan malam kesukaan keluarga yang ternyata sangat mudah dibuat sendiri di rumah kapan saja.', 'https://images.unsplash.com/photo-1539755530862-00f623c00f52?w=800&h=600&fit=crop&auto=format'),
  (17, 2, 12, 'Es Teh Manis Melati Segar', 'Seduhan teh tubruk melati pekat yang harum dengan gula asli dan es batu dingin yang menyegarkan.', 4, 10, FALSE, 'Mudah', 'Ibu Sari', 'Minuman paling populer di meja makan Indonesia — diseduh dari campuran dua merek teh tubruk favorit Ibu.', 'https://images.unsplash.com/photo-1556679343-c7306c1976bc?w=800&h=600&fit=crop&auto=format'),
  (18, 1, 5, 'Es Kopi Susu Gula Aren', 'Minuman kopi dingin kekinian dengan perpaduan kopi hitam pekat, susu segar, dan manis legit gula aren.', 2, 10, TRUE, 'Mudah', 'Ayah Budi', 'Sejak Ayah tahu takaran pas gula arennya, keluarga tidak perlu lagi jajan es kopi susu di luar.', 'https://images.unsplash.com/photo-1461023058943-07fcbe16d735?w=800&h=600&fit=crop&auto=format'),
  (19, 2, 12, 'Es Jeruk Peras Murni', 'Minuman segar dari perasan jeruk manis asli dengan es batu, cocok menemani makan siang.', 2, 10, FALSE, 'Mudah', 'Ibu Sari', 'Minuman segar kaya vitamin yang selalu dibuat Ibu setelah makan hidangan bersantan atau gorengan.', 'https://images.unsplash.com/photo-1613478223719-2ab802602423?w=800&h=600&fit=crop&auto=format'),
  (20, 3, 21, 'Opor Ayam Kampung Lebaran', 'Ayam kampung empuk dalam kuah santan gurih berbumbu kemiri, ketumbar, serai, dan taburan bawang goreng.', 6, 60, FALSE, 'Sedang', 'Nenek Ratna', 'Pasangan sejati ketupat dan sambal goreng di pagi Hari Raya yang selalu dinanti seluruh cucu.', 'https://images.unsplash.com/photo-1631452180519-c014fe946bc7?w=800&h=600&fit=crop&auto=format'),
  (21, 2, 14, 'Kolak Pisang Ubi Gula Merah', 'Hidangan manis berkuah santan dan gula aren harum pandan dengan potongan pisang kepok serta ubi kuning.', 5, 30, FALSE, 'Mudah', 'Ibu Sari', 'Menu primadona keluarga saat berbuka puasa di bulan Ramadan maupun hantaran hangat untuk tetangga.', 'https://images.unsplash.com/photo-1666239308347-4292ea2ff777?w=800&h=600&fit=crop&auto=format');

INSERT INTO `bahan_resep` (`id_resep`, `urutan`, `nama_bahan`, `jumlah`, `satuan`, `kelompok`) VALUES
  (1, 1, 'Daging sapi', 1000, 'gram', 'Daging'),
  (1, 2, 'Santan kental', 1000, 'ml', 'Lainnya'),
  (1, 3, 'Bawang merah', 12, 'siung', 'Bumbu'),
  (1, 4, 'Cabai merah', 15, 'buah', 'Sayur'),
  (2, 1, 'Nasi putih', 2, 'piring', 'Lainnya'),
  (2, 2, 'Bawang merah', 4, 'siung', 'Bumbu'),
  (2, 3, 'Telur', 2, 'butir', 'Lainnya'),
  (3, 1, 'Beras putih', 200, 'gram', 'Lainnya'),
  (3, 2, 'Dada ayam', 250, 'gram', 'Daging'),
  (3, 3, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (3, 4, 'Kunyit', 2, 'cm', 'Bumbu'),
  (3, 5, 'Daun seledri', 2, 'batang', 'Sayur'),
  (3, 6, 'Kecap manis', 2, 'sdm', 'Bumbu'),
  (4, 1, 'Telur ayam', 4, 'butir', 'Lainnya'),
  (4, 2, 'Daun bawang', 2, 'batang', 'Sayur'),
  (4, 3, 'Bawang merah', 4, 'siung', 'Bumbu'),
  (4, 4, 'Cabai merah', 3, 'buah', 'Sayur'),
  (4, 5, 'Tepung beras', 1, 'sdm', 'Lainnya'),
  (5, 1, 'Ayam kampung', 500, 'gram', 'Daging'),
  (5, 2, 'Soun kering', 100, 'gram', 'Lainnya'),
  (5, 3, 'Tauge pendek', 100, 'gram', 'Sayur'),
  (5, 4, 'Telur rebus', 4, 'butir', 'Lainnya'),
  (5, 5, 'Serai', 2, 'batang', 'Bumbu'),
  (5, 6, 'Kunyit', 3, 'cm', 'Bumbu'),
  (6, 1, 'Ayam potong', 800, 'gram', 'Daging'),
  (6, 2, 'Bawang putih', 6, 'siung', 'Bumbu'),
  (6, 3, 'Kunyit', 4, 'cm', 'Bumbu'),
  (6, 4, 'Lengkuas parut', 5, 'cm', 'Bumbu'),
  (6, 5, 'Ketumbar bubuk', 1, 'sdm', 'Bumbu'),
  (6, 6, 'Daun salam', 3, 'lembar', 'Bumbu'),
  (7, 1, 'Dada ayam potong dadu', 250, 'gram', 'Daging'),
  (7, 2, 'Wortel', 2, 'buah', 'Sayur'),
  (7, 3, 'Kentang', 2, 'buah', 'Sayur'),
  (7, 4, 'Buncis', 100, 'gram', 'Sayur'),
  (7, 5, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (7, 6, 'Daun bawang & seledri', 2, 'batang', 'Sayur'),
  (8, 1, 'Tempe papan', 300, 'gram', 'Lainnya'),
  (8, 2, 'Kecap manis', 4, 'sdm', 'Bumbu'),
  (8, 3, 'Bawang merah', 5, 'siung', 'Bumbu'),
  (8, 4, 'Bawang putih', 3, 'siung', 'Bumbu'),
  (8, 5, 'Cabai merah keriting', 5, 'buah', 'Sayur'),
  (9, 1, 'Kangkung segar', 2, 'ikat', 'Sayur'),
  (9, 2, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (9, 3, 'Cabai rawit merah', 4, 'buah', 'Sayur'),
  (9, 4, 'Saus tiram', 2, 'sdm', 'Bumbu'),
  (10, 1, 'Mie telur kering', 200, 'gram', 'Lainnya'),
  (10, 2, 'Telur ayam', 2, 'butir', 'Lainnya'),
  (10, 3, 'Bakso sapi', 6, 'buah', 'Daging'),
  (10, 4, 'Sawi hijau', 1, 'ikat', 'Sayur'),
  (10, 5, 'Kecap manis', 3, 'sdm', 'Bumbu'),
  (10, 6, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (11, 1, 'Dada ayam fillet', 500, 'gram', 'Daging'),
  (11, 2, 'Kacang tanah goreng', 200, 'gram', 'Lainnya'),
  (11, 3, 'Kecap manis', 5, 'sdm', 'Bumbu'),
  (11, 4, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (11, 5, 'Cabai merah', 4, 'buah', 'Sayur'),
  (11, 6, 'Jeruk limau', 1, 'buah', 'Bumbu'),
  (12, 1, 'Bakso sapi siap masak', 20, 'buah', 'Daging'),
  (12, 2, 'Tulang sumsum sapi', 300, 'gram', 'Daging'),
  (12, 3, 'Bihun jagung', 100, 'gram', 'Lainnya'),
  (12, 4, 'Sawi hijau', 1, 'ikat', 'Sayur'),
  (12, 5, 'Bawang putih goreng', 6, 'siung', 'Bumbu'),
  (13, 1, 'Ayam potong', 600, 'gram', 'Daging'),
  (13, 2, 'Bawang bombay', 1, 'buah', 'Sayur'),
  (13, 3, 'Bawang putih', 4, 'siung', 'Bumbu'),
  (13, 4, 'Kecap manis', 5, 'sdm', 'Bumbu'),
  (13, 5, 'Mentega', 2, 'sdm', 'Lainnya'),
  (14, 1, 'Tepung terigu', 200, 'gram', 'Lainnya'),
  (14, 2, 'Tepung beras', 2, 'sdm', 'Lainnya'),
  (14, 3, 'Wortel iris korek api', 2, 'buah', 'Sayur'),
  (14, 4, 'Kol iris tipis', 150, 'gram', 'Sayur'),
  (14, 5, 'Daun bawang', 2, 'batang', 'Sayur'),
  (14, 6, 'Bawang putih', 3, 'siung', 'Bumbu'),
  (15, 1, 'Pisang kepok matang', 8, 'buah', 'Sayur'),
  (15, 2, 'Tepung beras', 100, 'gram', 'Lainnya'),
  (15, 3, 'Tepung terigu', 50, 'gram', 'Lainnya'),
  (15, 4, 'Gula pasir', 1, 'sdm', 'Bumbu'),
  (15, 5, 'Margarin cair', 1, 'sdm', 'Lainnya'),
  (16, 1, 'Kulit lumpia siap pakai', 10, 'lembar', 'Lainnya'),
  (16, 2, 'Telur ayam', 4, 'butir', 'Lainnya'),
  (16, 3, 'Daun bawang iris halus', 4, 'batang', 'Sayur'),
  (16, 4, 'Daging cincang matang', 100, 'gram', 'Daging'),
  (16, 5, 'Bumbu kari bubuk', 1, 'sdt', 'Bumbu'),
  (17, 1, 'Teh tubruk melati', 3, 'sdm', 'Lainnya'),
  (17, 2, 'Gula pasir', 5, 'sdm', 'Bumbu'),
  (17, 3, 'Air panas mendidih', 500, 'ml', 'Lainnya'),
  (17, 4, 'Es batu', 400, 'gram', 'Lainnya'),
  (18, 1, 'Kopi bubuk tanpa ampas', 2, 'sdm', 'Lainnya'),
  (18, 2, 'Gula aren cair', 4, 'sdm', 'Bumbu'),
  (18, 3, 'Susu cair full cream', 300, 'ml', 'Lainnya'),
  (18, 4, 'Es batu', 200, 'gram', 'Lainnya'),
  (19, 1, 'Jeruk peras manis', 6, 'buah', 'Sayur'),
  (19, 2, 'Gula pasir larutkan', 2, 'sdm', 'Bumbu'),
  (19, 3, 'Air matang dingin', 200, 'ml', 'Lainnya'),
  (19, 4, 'Es batu', 150, 'gram', 'Lainnya'),
  (20, 1, 'Ayam kampung potong', 1000, 'gram', 'Daging'),
  (20, 2, 'Santan sedang', 800, 'ml', 'Lainnya'),
  (20, 3, 'Kemiri sangrai', 5, 'butir', 'Bumbu'),
  (20, 4, 'Bawang merah', 10, 'siung', 'Bumbu'),
  (20, 5, 'Bawang putih', 5, 'siung', 'Bumbu'),
  (20, 6, 'Serai & lengkuas', 2, 'batang', 'Bumbu'),
  (21, 1, 'Pisang kepok matang', 6, 'buah', 'Sayur'),
  (21, 2, 'Ubi kuning kupas', 300, 'gram', 'Sayur'),
  (21, 3, 'Gula merah sisir', 200, 'gram', 'Bumbu'),
  (21, 4, 'Santan sedang', 700, 'ml', 'Lainnya'),
  (21, 5, 'Daun pandan', 2, 'lembar', 'Bumbu');

INSERT INTO `langkah_resep` (`id_resep`, `nomor_urut`, `instruksi`) VALUES
  (1, 1, 'Haluskan bawang merah, bawang putih, cabai, jahe, dan lengkuas.'),
  (1, 2, 'Masukkan santan dan bumbu halus ke dalam wajan besar, aduk di atas api sedang.'),
  (1, 3, 'Tambahkan daging, lalu masak sambil terus diaduk hingga santan mengental dan rendang kering.'),
  (2, 1, 'Ulek bawang, cabai, dan terasi.'),
  (2, 2, 'Tumis bumbu, masukkan nasi dan kecap manis.'),
  (2, 3, 'Sajikan dengan telur ceplok dan kerupuk.'),
  (3, 1, 'Masak beras dengan air kaldu ayam dan sedikit garam sambil terus diaduk hingga menjadi bubur yang lembut.'),
  (3, 2, 'Tumis bumbu halus bawang merah, bawang putih, kunyit, dan ketumbar, lalu masukkan ke rebusan ayam untuk membuat kuah kuning.'),
  (3, 3, 'Angkat ayam, goreng sebentar lalu suwir-suwir dagingnya.'),
  (3, 4, 'Tuang bubur ke mangkuk, siram kuah kuning, lalu beri suwiran ayam, seledri, bawang goreng, dan kerupuk.'),
  (4, 1, 'Iris tipis bawang merah, cabai merah, dan daun bawang.'),
  (4, 2, 'Kocok lepas telur bersama irisan bumbu, garam, lada, dan larutan tepung beras agar dadar tebal dan padat.'),
  (4, 3, 'Panaskan minyak agak banyak di wajan, tuang adonan telur dan masak dengan api sedang hingga kedua sisi kuning keemasan.'),
  (5, 1, 'Rebus ayam bersama serai dan daun salam hingga empuk, lalu angkat ayam dan saring kaldunya.'),
  (5, 2, 'Tumis bumbu halus bawang putih, bawang merah, kemiri, kunyit, dan jahe hingga harum, kemudian masukkan ke panci kaldu.'),
  (5, 3, 'Goreng ayam sebentar lalu suwir-suwir dagingnya.'),
  (5, 4, 'Tata soun, tauge, kol iris, suwiran ayam, dan telur rebus di mangkuk, lalu siram kuah soto mendidih.'),
  (6, 1, 'Haluskan bawang putih, bawang merah, kemiri, kunyit, dan ketumbar.'),
  (6, 2, 'Ungkep potongan ayam bersama bumbu halus, parutan lengkuas, daun salam, serai, dan air secukupnya hingga air menyusut.'),
  (6, 3, 'Panaskan minyak banyak, goreng ayam beserta bumbu lengkuasnya hingga kuning kecokelatan dan garing.'),
  (7, 1, 'Rebus potongan ayam dalam air mendidih hingga berkaldu dan buang buih di permukaannya agar kuah bening.'),
  (7, 2, 'Tumis bawang putih geprek dan lada bubuk hingga wangi, lalu tuang ke dalam panci kaldu.'),
  (7, 3, 'Masukkan kentang dan wortel terlebih dahulu hingga setengah empuk, lalu tambahkan buncis, kol, daun bawang, dan seledri.'),
  (7, 4, 'Koreksi rasa dengan garam serta sedikit gula, angkat, dan sajikan dengan taburan bawang goreng.'),
  (8, 1, 'Potong tempe memanjang seperti korek api, lalu goreng setengah kering dan tiriskan.'),
  (8, 2, 'Tumis irisan bawang merah, bawang putih, cabai merah, daun salam, dan lengkuas hingga harum.'),
  (8, 3, 'Masukkan tempe goreng, tambahkan kecap manis, sedikit air, garam, dan lada, lalu aduk hingga bumbu meresap.'),
  (9, 1, 'Petik daun dan batang muda kangkung, lalu cuci bersih di bawah air mengalir.'),
  (9, 2, 'Tumis bawang putih cincang dan irisan cabai hingga harum dan kekuningan.'),
  (9, 3, 'Besarkan api, masukkan kangkung, saus tiram, dan sedikit air, lalu aduk cepat hingga layu dan segera angkat.'),
  (10, 1, 'Rebus mie telur hingga setengah matang, tiriskan dan beri satu sendok minyak agar tidak lengket.'),
  (10, 2, 'Haluskan bawang putih, bawang merah, kemiri sangrai, dan merica, lalu tumis hingga matang.'),
  (10, 3, 'Sisihkan bumbu ke pinggir wajan, masukkan telur untuk dibuat orak-arik, lalu masukkan irisan bakso dan sawi hijau.'),
  (10, 4, 'Masukkan mie dan kecap manis, aduk rata di atas api besar hingga beraroma smokey, lalu sajikan.'),
  (11, 1, 'Potong dadu daging ayam, tusukkan ke tusuk sate yang sudah direndam air.'),
  (11, 2, 'Haluskan kacang tanah goreng bersama bawang putih, bawang merah, dan cabai yang sudah digoreng, lalu masak dengan air dan gula merah hingga berminyak.'),
  (11, 3, 'Olesi sate dengan campuran sedikit bumbu kacang dan kecap manis, lalu bakar di atas panggangan hingga matang kecokelatan.'),
  (11, 4, 'Sajikan sate ayam dengan siraman saus kacang, kecap manis, bawang merah iris, dan perasan jeruk limau.'),
  (12, 1, 'Rebus tulang sapi dengan api kecil hingga menghasilkan kaldu yang gurih dan harum.'),
  (12, 2, 'Haluskan bawang putih goreng dan merica butiran, lalu masukkan ke dalam kuah kaldu bersama garam.'),
  (12, 3, 'Masukkan bakso sapi dan masak hingga bakso mengapung serta mekar.'),
  (12, 4, 'Susun bihun dan sawi rebus di mangkuk, tuang bakso beserta kuah panasnya, lalu taburi seledri dan bawang goreng.'),
  (13, 1, 'Bumbui ayam dengan garam dan merica, lalu goreng setengah matang dan tiriskan.'),
  (13, 2, 'Panaskan mentega, tumis bawang putih cincang dan irisan bawang bombay hingga layu serta harum.'),
  (13, 3, 'Masukkan ayam goreng, tambahkan kecap manis, saus tiram, sedikit air, dan pala bubuk, lalu masak hingga kuah mengental.'),
  (14, 1, 'Campurkan tepung terigu, tepung beras, bawang putih halus, ketumbar, garam, dan air dingin hingga menjadi adonan kental.'),
  (14, 2, 'Masukkan irisan wortel, kol, tauge, dan daun bawang, lalu aduk rata.'),
  (14, 3, 'Sendokkan adonan ke dalam minyak panas dengan api sedang, goreng hingga kedua sisinya kuning keemasan dan renyah.'),
  (15, 1, 'Kupas pisang kepok dan belah dua memanjang atau bentuk kipas tanpa putus.'),
  (15, 2, 'Aduk rata tepung beras, tepung terigu, gula, sejumput garam, margarin cair, dan air hingga adonan pas kekentalannya.'),
  (15, 3, 'Celupkan pisang ke dalam adonan tepung, lalu goreng di minyak panas hingga kulitnya garing kecokelatan.'),
  (16, 1, 'Kocok lepas telur bersama irisan daun bawang, daging cincang, bawang putih bubuk, bumbu kari, garam, dan merica.'),
  (16, 2, 'Bentangkan kulit lumpia, beri dua sendok makan adonan telur di tengahnya, lalu lipat rapi berbentuk amplop.'),
  (16, 3, 'Segera goreng di wajan datar dengan minyak sedang hingga kedua sisinya garing dan keemasan.'),
  (17, 1, 'Seduh teh tubruk melati dengan air mendidih, diamkan selama 5 menit hingga warnanya pekat dan aromanya keluar.'),
  (17, 2, 'Saring ampas teh ke dalam teko, tambahkan gula pasir selagi teh masih panas, lalu aduk hingga larut.'),
  (17, 3, 'Siapkan gelas berisi penuh es batu, lalu tuang teh manis hangat ke dalamnya dan sajikan segera.'),
  (18, 1, 'Seduh kopi dengan sedikit air panas hingga larut dan pekat, lalu biarkan hangat.'),
  (18, 2, 'Tuang gula aren cair di dasar gelas saji, masukkan es batu hingga hampir penuh.'),
  (18, 3, 'Tuangkan susu cair dingin, lalu siram ekstrak kopi di bagian paling atas dan aduk sebelum diminum.'),
  (19, 1, 'Belah dua buah jeruk peras, lalu peras airnya menggunakan alat pemeras jeruk sambil disaring bijinya.'),
  (19, 2, 'Campurkan air perasan jeruk dengan larutan gula pasir dan air dingin di dalam gelas.'),
  (19, 3, 'Tambahkan es batu secukupnya, aduk rata, dan siap disajikan.'),
  (20, 1, 'Haluskan bawang merah, bawang putih, kemiri sangrai, ketumbar, jintan, jahe, dan merica.'),
  (20, 2, 'Tumis bumbu halus bersama serai, lengkuas, daun salam, dan daun jeruk hingga matang serta harum.'),
  (20, 3, 'Masukkan potongan ayam, aduk hingga berubah warna, lalu tuang santan secara bertahap sambil terus diaduk.'),
  (20, 4, 'Masak dengan api kecil hingga daging ayam empuk dan kuah santan meresap gurih, lalu taburi bawang goreng.'),
  (21, 1, 'Rebus gula merah bersama air sedikit dan daun pandan hingga larut, lalu saring ke dalam panci bersih.'),
  (21, 2, 'Masukkan potongan ubi kuning, masak hingga ubi setengah empuk.'),
  (21, 3, 'Tambahkan potongan pisang kepok, santan, dan sejumput garam, lalu masak sambil diaduk perlahan agar santan tidak pecah.');

-- Grup contoh: dibuat pengguna, anggota bergabung lewat kode/tautan undangan
INSERT INTO `grup` (`id_grup`, `nama_grup`, `id_pembuat`, `kode_undangan`) VALUES
  (1, 'Keluarga Santoso', 1, 'SNTSKLG2'),
  (2, 'Arisan Ibu-Ibu', 2, 'ARSNBU45');

INSERT INTO `anggota_grup` (`id_grup`, `id_pengguna`) VALUES
  (1, 1), (1, 2), (1, 3),
  (2, 2), (2, 3);

-- Semua resep contoh dibagikan ke grup Keluarga Santoso; beberapa resep Ibu Sari juga ke grup Arisan
INSERT INTO `resep_grup` (`id_resep`, `id_grup`)
  SELECT `id_resep`, 1 FROM `resep`;
INSERT INTO `resep_grup` (`id_resep`, `id_grup`) VALUES
  (4, 2), (6, 2), (9, 2);

INSERT INTO `aktivitas_grup` (`id_grup`, `id_pengguna`, `nama_pelaku`, `aksi`, `objek`) VALUES
  (1, 1, 'Ayah Budi', 'membuat grup', 'Keluarga Santoso'),
  (1, 2, 'Ibu Sari', 'bergabung ke grup', 'Keluarga Santoso'),
  (1, 3, 'Nenek Ratna', 'bergabung ke grup', 'Keluarga Santoso'),
  (2, 2, 'Ibu Sari', 'membuat grup', 'Arisan Ibu-Ibu'),
  (2, 3, 'Nenek Ratna', 'bergabung ke grup', 'Arisan Ibu-Ibu');

-- Favorit Ayah Budi atas resep anggota lain (favorit resep miliknya sendiri ada di resep.favorit)
INSERT INTO `favorit_resep` (`id_pengguna`, `id_resep`) VALUES
  (1, 1),
  (1, 3),
  (1, 5),
  (1, 6),
  (1, 7),
  (1, 12),
  (1, 14),
  (1, 15),
  (1, 17),
  (1, 20),
  (1, 21);

-- Menu contoh untuk minggu berjalan (Senin = awal minggu)
SET @senin := DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY);
INSERT INTO `menu_mingguan` (`id_pengguna`, `id_resep`, `tanggal`, `waktu_makan`, `jenis_hidangan`) VALUES
  (1, 2, DATE_ADD(@senin, INTERVAL 0 DAY), 'Sarapan', 'Utama'),
  (1, 6, DATE_ADD(@senin, INTERVAL 0 DAY), 'Makan Siang', 'Utama'),
  (1, 10, DATE_ADD(@senin, INTERVAL 0 DAY), 'Makan Malam', 'Utama'),
  (1, 3, DATE_ADD(@senin, INTERVAL 1 DAY), 'Sarapan', 'Utama'),
  (1, 7, DATE_ADD(@senin, INTERVAL 1 DAY), 'Makan Siang', 'Utama'),
  (1, 4, DATE_ADD(@senin, INTERVAL 2 DAY), 'Sarapan', 'Utama'),
  (1, 8, DATE_ADD(@senin, INTERVAL 2 DAY), 'Makan Siang', 'Utama'),
  (1, 1, DATE_ADD(@senin, INTERVAL 2 DAY), 'Makan Malam', 'Utama'),
  (1, 5, DATE_ADD(@senin, INTERVAL 3 DAY), 'Sarapan', 'Utama'),
  (1, 12, DATE_ADD(@senin, INTERVAL 3 DAY), 'Makan Malam', 'Utama'),
  (1, 9, DATE_ADD(@senin, INTERVAL 4 DAY), 'Makan Siang', 'Utama'),
  (1, 13, DATE_ADD(@senin, INTERVAL 4 DAY), 'Makan Malam', 'Utama'),
  (1, 11, DATE_ADD(@senin, INTERVAL 5 DAY), 'Makan Malam', 'Utama'),
  (1, 3, DATE_ADD(@senin, INTERVAL 6 DAY), 'Sarapan', 'Utama'),
  (1, 20, DATE_ADD(@senin, INTERVAL 6 DAY), 'Makan Siang', 'Utama');
