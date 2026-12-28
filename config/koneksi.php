<?php
/**
 * Dapur Warisan — Konfigurasi aplikasi & koneksi database (MySQLi OOP).
 * Nilai default di bawah mengikuti instalasi bawaan Laragon.
 */
declare(strict_types=1);

/* ---------- Database ---------- */
const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = '';
const DB_NAME = 'dapur_warisan';
const DB_PORT = 3306;

/* Tampilkan detail error hanya saat pengembangan. Ubah ke false saat dipublikasikan. */
const APP_DEBUG = false;
const APP_TIMEZONE = 'Asia/Jakarta';

/*
 * URL dasar aplikasi untuk tautan di email (reset kata sandi) dan tautan undangan grup.
 * Kosongkan agar dideteksi otomatis dari alamat yang sedang dibuka,
 * atau isi lengkap, mis. 'http://dapur_warisan.test'.
 */
const APP_URL = '';

/* ---------- Email (fungsi mail() PHP; di Laragon: Menu → Preferences → Mail) ---------- */
const MAIL_FROM = 'no-reply@dapurwarisan.test';
const MAIL_FROM_NAME = 'Dapur Warisan';

/* ---------- Halaman (relatif terhadap root aplikasi) ---------- */
const PAGE_LOGIN = 'index.php';
const PAGE_BERANDA = 'beranda.php';
const PAGE_RESEP = 'resep.php';
const PAGE_RESEP_FORM = 'form.php';
const PAGE_RESEP_DETAIL = 'detail.php';
const PAGE_GRUP = 'grup.php';
const PAGE_GRUP_DETAIL = 'grup-detail.php';
const PAGE_GABUNG = 'gabung.php';
const PAGE_LUPA_SANDI = 'lupa-sandi.php';
const PAGE_ATUR_SANDI = 'atur-sandi.php';
const PAGE_PROFIL = 'profil.php';

/* ---------- Akun ---------- */
const PASSWORD_MIN = 6;
const PASSWORD_MAKS_BYTE = 72; // batas bcrypt
const KATEGORI_DEFAULT = ['Sarapan', 'Makan Siang', 'Makan Malam', 'Camilan', 'Minuman', 'Hidangan Penutup', 'Hari Raya'];

/* ---------- Unggahan foto resep ---------- */
const FOTO_RESEP_DIR = __DIR__ . '/../assets/uploads/resep/';
const FOTO_RESEP_URL = 'assets/uploads/resep/';
const FOTO_DEFAULT = 'https://images.unsplash.com/photo-1666239308347-4292ea2ff777?w=800&h=600&fit=crop&auto=format';
const FOTO_MAKS_BYTE = 2 * 1024 * 1024;   // 2 MB
const FOTO_MIN_DIMENSI = 200;             // piksel (lebar & tinggi)
const FOTO_MAKS_DIMENSI = 6000;           // piksel (lebar & tinggi)
const FOTO_TIPE_DIIZINKAN = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

/* ---------- Koneksi ---------- */
date_default_timezone_set(APP_TIMEZONE);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $koneksi = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    $koneksi->set_charset('utf8mb4');
    $koneksi->query("SET time_zone = '" . (new DateTime())->format('P') . "'");
} catch (mysqli_sql_exception $e) {
    error_log('[Dapur Warisan] Koneksi database gagal: ' . $e->getMessage());
    $pesan = APP_DEBUG
        ? 'Koneksi database gagal: ' . $e->getMessage()
        : 'Koneksi ke database gagal. Pastikan MySQL di Laragon sudah berjalan dan database "' . DB_NAME . '" sudah dibuat.';
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit($pesan);
}
