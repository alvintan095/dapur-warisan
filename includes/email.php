<?php
/**
 * Pengiriman email teks biasa dengan fungsi mail() bawaan PHP (tanpa pustaka tambahan).
 * Di Laragon aktifkan Menu → Preferences → Mail (Sendmail / Mail Catcher).
 */
declare(strict_types=1);

function kirim_email(string $keEmail, string $keNama, string $subjek, string $isi): bool
{
    if (!filter_var($keEmail, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    // Cegah header injection dari nama
    $nama = trim((string) preg_replace('/[\r\n"<>]+/', ' ', $keNama));
    $kepada = $nama !== '' ? mb_encode_mimeheader($nama, 'UTF-8', 'B') . ' <' . $keEmail . '>' : $keEmail;
    $header = implode("\r\n", [
        'From: ' . mb_encode_mimeheader(MAIL_FROM_NAME, 'UTF-8', 'B') . ' <' . MAIL_FROM . '>',
        'Reply-To: ' . MAIL_FROM,
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
        'X-Mailer: Dapur Warisan',
    ]);
    $isi = str_replace(["\r\n", "\r"], "\n", $isi);

    try {
        $terkirim = @mail($kepada, mb_encode_mimeheader($subjek, 'UTF-8', 'B'), $isi, $header);
    } catch (Throwable $e) {
        $terkirim = false;
        error_log('[Dapur Warisan] mail() error: ' . $e->getMessage());
    }
    if (!$terkirim) {
        error_log('[Dapur Warisan] Email gagal dikirim ke ' . $keEmail . ' (periksa pengaturan Mail di Laragon / php.ini).');
    }
    return $terkirim;
}
