<?php
/**
 * Titik muat bersama untuk semua halaman (*.php di root) dan skrip proses/.
 * Lapisan PHP tidak memakai JSON: halaman dirender di server, aksi memakai
 * formulir POST lalu redirect dengan pesan flash (pola Post/Redirect/Get).
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/resep.php';
require_once __DIR__ . '/grup.php';

muat_sesi_pengguna($koneksi);
