<?php
/**
 * Fungsi bantu umum: escape output, redirect + flash, input, old input,
 * CSRF, autentikasi, URL, dan query MySQLi berbasis prepared statement.
 */
declare(strict_types=1);

/* =========================================================
   Output & respons
   ========================================================= */
function e(?string $nilai): string
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Redirect 303 (Post/Redirect/Get) lalu hentikan skrip. */
function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

/** @param string|list<string> $pesan */
function berhasil(string|array $pesan, string $redirect): void
{
    set_flash('sukses', $pesan);
    redirect($redirect);
}

/** @param string|list<string> $pesan */
function gagal(string|array $pesan, string $redirect): void
{
    set_flash('error', $pesan);
    redirect($redirect);
}

function gagal_server(Throwable $e, string $konteks, string $redirect): void
{
    error_log('[Dapur Warisan] ' . $konteks . ': ' . $e->getMessage());
    gagal(APP_DEBUG ? $konteks . ': ' . $e->getMessage() : 'Terjadi kesalahan pada server. Silakan coba lagi.', $redirect);
}

function require_post(string $kembaliKe): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        gagal('Metode permintaan tidak diizinkan.', $kembaliKe);
    }
}

/** Jika kiriman melebihi post_max_size, PHP mengosongkan $_POST dan $_FILES. */
function cek_ukuran_kiriman(string $kembaliKe): void
{
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        gagal('Ukuran data yang dikirim melebihi batas server. Gunakan foto maksimal ' . (FOTO_MAKS_BYTE / 1024 / 1024) . ' MB.', $kembaliKe);
    }
}

/* =========================================================
   Input
   ========================================================= */
/** Ambil nilai $_POST sebagai string (array/kosong -> ''). */
function post_string(string $kunci, bool $trim = true): string
{
    $nilai = $_POST[$kunci] ?? '';
    if (!is_string($nilai)) {
        return '';
    }
    return $trim ? trim($nilai) : $nilai;
}

function get_string(string $kunci): string
{
    $nilai = $_GET[$kunci] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/** Rapikan spasi berlebih di dalam teks satu baris. */
function satu_baris(string $teks): string
{
    return trim((string) preg_replace('/\s+/u', ' ', $teks));
}

function post_int(string $kunci, int $min, int $maks): int|false
{
    return filter_var(post_string($kunci), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $maks]]);
}

function get_int(string $kunci, int $min = 1, int $maks = PHP_INT_MAX): int|false
{
    return filter_var(get_string($kunci), FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $maks]]);
}

/** @return list<int> daftar ID unik dari input array (name="x[]"). */
function post_daftar_id(string $kunci): array
{
    $hasil = [];
    foreach ((array) ($_POST[$kunci] ?? []) as $nilai) {
        $id = is_string($nilai) ? filter_var($nilai, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        if ($id !== false) {
            $hasil[$id] = $id;
        }
    }
    return array_values($hasil);
}

/**
 * Ubah textarea (satu item per baris) atau array input (name="x[]") menjadi daftar baris bersih.
 * @return list<string>
 */
function normalisasi_baris(mixed $input): array
{
    $baris = is_array($input) ? $input : (preg_split('/\R/u', (string) $input) ?: []);
    $hasil = [];
    foreach ($baris as $b) {
        if (is_string($b) && ($b = satu_baris($b)) !== '') {
            $hasil[] = $b;
        }
    }
    return $hasil;
}

function validasi_password(string $password): ?string
{
    if (mb_strlen($password) < PASSWORD_MIN) {
        return 'Kata sandi minimal ' . PASSWORD_MIN . ' karakter.';
    }
    if (strlen($password) > PASSWORD_MAKS_BYTE) {
        return 'Kata sandi maksimal ' . PASSWORD_MAKS_BYTE . ' karakter.';
    }
    return null;
}

/* =========================================================
   Flash message & old input
   ========================================================= */
/** @param string|list<string> $pesan  Tipe: 'sukses' | 'error' */
function set_flash(string $tipe, string|array $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => array_values((array) $pesan)];
}

/** @return array{tipe: string, pesan: list<string>}|null */
function get_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

function set_old(array $data): void
{
    $_SESSION['old'] = $data;
}

/** Ambil sekaligus hapus old input. Panggil sekali di awal halaman formulir. */
function take_old(): array
{
    $old = $_SESSION['old'] ?? [];
    unset($_SESSION['old']);
    return is_array($old) ? $old : [];
}

function clear_old(): void
{
    unset($_SESSION['old']);
}

/* =========================================================
   CSRF
   ========================================================= */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Sisipkan di setiap <form method="post">: <?= csrf_field() ?> */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token)
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $token);
}

function require_csrf(string $kembaliKe): void
{
    if (!verify_csrf()) {
        gagal('Sesi formulir telah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.', $kembaliKe);
    }
}

/* =========================================================
   Autentikasi (satu aktor: Pengguna)
   ========================================================= */
function is_logged_in(): bool
{
    return isset($_SESSION['user']['id']);
}

function current_user_id(): int
{
    return (int) ($_SESSION['user']['id'] ?? 0);
}

function current_user_nama(): string
{
    return (string) ($_SESSION['user']['nama'] ?? '');
}

function current_user_email(): string
{
    return (string) ($_SESSION['user']['email'] ?? '');
}

function require_login(string $halamanLogin): void
{
    if (!is_logged_in()) {
        gagal('Silakan masuk terlebih dahulu.', $halamanLogin);
    }
}

/** Simpan pengguna ke sesi setelah masuk/daftar (ID sesi diganti untuk mencegah session fixation). */
function set_user_session(array $user): void
{
    session_regenerate_id(true);
    unset($_SESSION['login_gagal'], $_SESSION['login_terkunci_sampai'], $_SESSION['csrf_token']);
    clear_old();
    $_SESSION['user'] = [
        'id'       => (int) $user['id'],
        'nama'     => (string) $user['nama'],
        'email'    => (string) $user['email'],
        'login_at' => time(),
    ];
    $_SESSION['aktivitas_terakhir'] = time();
}

function hapus_user_session(): void
{
    unset($_SESSION['user']);
    session_regenerate_id(true);
}

/**
 * Cocokkan sesi dengan database di setiap permintaan:
 * akun yang dihapus atau kata sandi yang diubah setelah sesi dimulai membuat sesi tidak berlaku.
 */
function muat_sesi_pengguna(mysqli $db): void
{
    if (!is_logged_in()) {
        return;
    }
    try {
        $user = query_satu(
            $db,
            'SELECT nama, email, UNIX_TIMESTAMP(sandi_diubah_pada) AS sandi_diubah FROM pengguna WHERE id_pengguna = ?',
            'i',
            [current_user_id()]
        );
    } catch (mysqli_sql_exception $e) {
        error_log('[Dapur Warisan] Gagal memeriksa sesi: ' . $e->getMessage());
        return;
    }
    $loginAt = (int) ($_SESSION['user']['login_at'] ?? 0);
    if (!$user || ($user['sandi_diubah'] !== null && (int) $user['sandi_diubah'] > $loginAt)) {
        hapus_user_session();
        set_flash('error', 'Sesi Anda tidak berlaku lagi karena kata sandi telah diubah. Silakan masuk kembali.');
        return;
    }
    $_SESSION['user']['nama'] = (string) $user['nama'];
    $_SESSION['user']['email'] = (string) $user['email'];
}

/** Setelah masuk/daftar: lanjutkan ke konfirmasi gabung grup bila pengguna datang dari tautan undangan. */
function tujuan_setelah_masuk(string $prefix = ''): string
{
    $kode = $_SESSION['gabung_kode'] ?? '';
    unset($_SESSION['gabung_kode']);
    if (is_string($kode) && $kode !== '') {
        return $prefix . PAGE_GABUNG . '?kode=' . rawurlencode($kode);
    }
    return $prefix . PAGE_BERANDA;
}

/* =========================================================
   URL
   ========================================================= */
/** Halaman yang sedang dibuka (mis. "resep.php?kategori=Sarapan") untuk field `kembali`. */
function halaman_sekarang(): string
{
    $halaman = basename((string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH)) ?: PAGE_BERANDA;
    $query = (string) parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_QUERY);
    return $halaman . ($query !== '' ? '?' . $query : '');
}

/** Alamat kembali yang aman dari field `kembali` (hanya halaman lokal aplikasi). */
function alamat_kembali(string $default): string
{
    $kembali = post_string('kembali');
    if ($kembali !== '' && preg_match('#^[a-z][a-z\-]*\.php(\?[A-Za-z0-9_\-=&%.+]*)?$#', $kembali)) {
        return '../' . $kembali;
    }
    return $default;
}

/** URL lengkap aplikasi (untuk email & tautan undangan). */
function url_aplikasi(string $path = ''): string
{
    if (APP_URL !== '') {
        return rtrim(APP_URL, '/') . '/' . ltrim($path, '/');
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) {
        $host = 'localhost';
    }
    $dir = str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/')));
    if (basename($dir) === 'proses') {
        $dir = dirname($dir);
    }
    $dir = rtrim($dir, '/');
    return ($https ? 'https' : 'http') . '://' . $host . $dir . '/' . ltrim($path, '/');
}

/* =========================================================
   Query MySQLi (prepared statement)
   ========================================================= */
/** @return list<array<string, mixed>> */
function query_semua(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $stmt = $db->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $rows;
}

/** @return array<string, mixed>|null */
function query_satu(mysqli $db, string $sql, string $types = '', array $params = []): ?array
{
    return query_semua($db, $sql, $types, $params)[0] ?? null;
}

/** Jalankan INSERT/UPDATE/DELETE. Mengembalikan jumlah baris terdampak (ID baru: $db->insert_id). */
function eksekusi(mysqli $db, string $sql, string $types = '', array $params = []): int
{
    $stmt = $db->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $baris = $stmt->affected_rows;
    $stmt->close();
    return $baris;
}

/** Placeholder "?, ?, ?" untuk klausa IN dengan prepared statement. */
function placeholder(int $jumlah): string
{
    return implode(', ', array_fill(0, max(1, $jumlah), '?'));
}
