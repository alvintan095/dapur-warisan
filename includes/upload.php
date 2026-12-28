<?php
/**
 * Validasi & penyimpanan foto resep.
 * Butuh konstanta FOTO_* dari config/koneksi.php.
 */
declare(strict_types=1);

/**
 * Simpan foto resep yang diunggah.
 * Foto bersifat opsional: tanpa file -> [null, null].
 *
 * @return array{0: ?string, 1: ?string} [nama file tersimpan, pesan error]
 */
function simpan_foto_resep(mixed $file): array
{
    if (!is_array($file) || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (is_array($file['error'])) {
        return [null, 'Unggah satu foto saja untuk setiap resep.'];
    }

    $batasMb = FOTO_MAKS_BYTE / 1024 / 1024;
    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return [null, "Ukuran foto maksimal {$batasMb} MB."];
        case UPLOAD_ERR_PARTIAL:
            return [null, 'Foto hanya terunggah sebagian. Silakan coba lagi.'];
        default:
            error_log('[Dapur Warisan] Upload gagal, kode error: ' . $file['error']);
            return [null, 'Server gagal menerima foto. Silakan coba lagi.'];
    }

    $tmp = (string) $file['tmp_name'];
    if (!is_uploaded_file($tmp)) {
        return [null, 'Unggahan foto tidak valid.'];
    }
    $ukuran = (int) filesize($tmp);
    if ($ukuran <= 0) {
        return [null, 'File foto kosong.'];
    }
    if ($ukuran > FOTO_MAKS_BYTE) {
        return [null, "Ukuran foto maksimal {$batasMb} MB."];
    }

    // Tipe ditentukan dari isi file (bukan dari nama/ekstensi kiriman pengguna)
    $info = @getimagesize($tmp);
    if ($info === false) {
        return [null, 'File yang diunggah bukan gambar yang valid.'];
    }
    $mime = class_exists('finfo') ? (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp) : (string) $info['mime'];
    if (!isset(FOTO_TIPE_DIIZINKAN[$mime]) || $mime !== $info['mime']) {
        return [null, 'Format foto harus JPG, PNG, atau WEBP.'];
    }

    [$lebar, $tinggi] = $info;
    if ($lebar < FOTO_MIN_DIMENSI || $tinggi < FOTO_MIN_DIMENSI) {
        return [null, 'Resolusi foto terlalu kecil (minimal ' . FOTO_MIN_DIMENSI . ' × ' . FOTO_MIN_DIMENSI . ' piksel).'];
    }
    if ($lebar > FOTO_MAKS_DIMENSI || $tinggi > FOTO_MAKS_DIMENSI) {
        return [null, 'Resolusi foto terlalu besar (maksimal ' . FOTO_MAKS_DIMENSI . ' × ' . FOTO_MAKS_DIMENSI . ' piksel).'];
    }

    if (!is_dir(FOTO_RESEP_DIR) && !mkdir(FOTO_RESEP_DIR, 0755, true) && !is_dir(FOTO_RESEP_DIR)) {
        error_log('[Dapur Warisan] Folder unggahan tidak dapat dibuat: ' . FOTO_RESEP_DIR);
        return [null, 'Server gagal menyimpan foto. Silakan coba lagi.'];
    }

    // Nama acak: mencegah tebak nama, bentrok nama, dan path traversal
    $namaFile = 'resep_' . bin2hex(random_bytes(16)) . '.' . FOTO_TIPE_DIIZINKAN[$mime];
    if (!move_uploaded_file($tmp, FOTO_RESEP_DIR . $namaFile)) {
        error_log('[Dapur Warisan] move_uploaded_file gagal ke ' . FOTO_RESEP_DIR);
        return [null, 'Server gagal menyimpan foto. Silakan coba lagi.'];
    }
    @chmod(FOTO_RESEP_DIR . $namaFile, 0644);

    return [$namaFile, null];
}

/** Hapus foto (mis. ketika INSERT ke database gagal). */
function hapus_foto_resep(?string $namaFile): void
{
    if ($namaFile === null || $namaFile === '' || basename($namaFile) !== $namaFile) {
        return;
    }
    $path = FOTO_RESEP_DIR . $namaFile;
    if (is_file($path)) {
        @unlink($path);
    }
}
