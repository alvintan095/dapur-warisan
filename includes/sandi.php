<?php
/**
 * Pengaturan ulang & perubahan kata sandi dengan verifikasi email.
 * Token acak dikirim lewat email; yang disimpan di database hanya hash SHA-256-nya.
 */
declare(strict_types=1);

require_once __DIR__ . '/email.php';

const RESET_MASA_BERLAKU_MENIT = 30;
const RESET_MAKS_PER_JAM = 3;

const PESAN_RESET_UMUM = 'Jika email terdaftar, tautan untuk mengatur kata sandi telah dikirim. Periksa kotak masuk Anda.';

/**
 * Buat token baru (token lama dibatalkan) lalu kirim tautan verifikasi ke email pengguna.
 * @return string 'terkirim' | 'dibatasi' | 'gagal'
 */
function minta_tautan_sandi(mysqli $db, array $user): string
{
    $jumlah = (int) (query_satu(
        $db,
        'SELECT COUNT(*) AS n FROM reset_kata_sandi WHERE id_pengguna = ? AND dibuat_pada > (NOW() - INTERVAL 1 HOUR)',
        'i',
        [$user['id']]
    )['n'] ?? 0);
    if ($jumlah >= RESET_MAKS_PER_JAM) {
        return 'dibatasi';
    }

    $token = bin2hex(random_bytes(32));
    $db->begin_transaction();
    try {
        eksekusi($db, 'UPDATE reset_kata_sandi SET dipakai_pada = NOW() WHERE id_pengguna = ? AND dipakai_pada IS NULL', 'i', [$user['id']]);
        eksekusi(
            $db,
            'INSERT INTO reset_kata_sandi (id_pengguna, hash_token, kedaluwarsa_pada) VALUES (?, ?, NOW() + INTERVAL ' . RESET_MASA_BERLAKU_MENIT . ' MINUTE)',
            'is',
            [$user['id'], hash('sha256', $token)]
        );
        $db->commit();
    } catch (mysqli_sql_exception $e) {
        $db->rollback();
        throw $e;
    }

    $tautan = url_aplikasi(PAGE_ATUR_SANDI . '?token=' . $token);
    $isi = 'Halo ' . $user['nama'] . ",\n\n"
        . "Kami menerima permintaan untuk mengatur kata sandi akun Dapur Warisan Anda.\n"
        . "Buka tautan berikut untuk membuat kata sandi baru:\n\n"
        . $tautan . "\n\n"
        . 'Tautan ini berlaku ' . RESET_MASA_BERLAKU_MENIT . " menit dan hanya dapat dipakai satu kali.\n\n"
        . "Abaikan email ini jika Anda tidak memintanya. Kata sandi Anda tidak akan berubah.\n\n"
        . "Salam hangat,\nDapur Warisan\n";

    return kirim_email((string) $user['email'], (string) $user['nama'], 'Atur kata sandi Dapur Warisan', $isi) ? 'terkirim' : 'gagal';
}

/** Token yang valid (belum dipakai & belum kedaluwarsa) beserta data pengguna. */
function cari_token_sandi(mysqli $db, string $token): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return null;
    }
    $hash = hash('sha256', $token);
    $row = query_satu(
        $db,
        'SELECT pr.id_reset AS id, pr.id_pengguna AS user_id, pr.hash_token AS token_hash, u.nama, u.email
         FROM reset_kata_sandi pr JOIN pengguna u ON u.id_pengguna = pr.id_pengguna
         WHERE pr.hash_token = ? AND pr.dipakai_pada IS NULL AND pr.kedaluwarsa_pada > NOW()',
        's',
        [$hash]
    );
    return $row && hash_equals((string) $row['token_hash'], $hash) ? $row : null;
}
