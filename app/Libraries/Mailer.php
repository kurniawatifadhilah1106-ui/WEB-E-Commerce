<?php
declare(strict_types=1);

namespace App\Libraries;

/**
 * Pengirim surel terpusat. Bila toko.mailFileTransport=true (pengembangan/uji), pesan ditulis ke
 * writable/mail/*.eml sehingga tautan verifikasi/reset dapat dipakai tanpa SMTP. Produksi memakai SMTP.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $html, string $context = ''): bool
    {
        if (filter_var(env('toko.mailForceFail', false), FILTER_VALIDATE_BOOLEAN)) {
            log_message('error', 'Surel gagal (simulasi): ' . $context);
            return false;
        }
        try {
            if (filter_var(env('toko.mailFileTransport', false), FILTER_VALIDATE_BOOLEAN)) {
                $dir = WRITEPATH . 'mail';
                if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
                    return false;
                }
                $file = $dir . DIRECTORY_SEPARATOR . sprintf('%s-%s-%s.eml', date('YmdHis'), substr(md5($to), 0, 8), bin2hex(random_bytes(3)));
                return file_put_contents($file, "To: {$to}\nSubject: {$subject}\n\n{$html}\n") !== false;
            }
            $mail = service('email');
            $mail->clear(true);
            $mail->setTo($to);
            $mail->setSubject($subject);
            $mail->setMessage($html);
            if (!$mail->send(false)) {
                log_message('error', 'Pengiriman email gagal: ' . $context);
                return false;
            }
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Pengiriman email gagal: ' . $context . '; ' . $e->getMessage());
            return false;
        }
    }

    /** Menaruh surel ke antrean tabel (tidak mengirim langsung); dikirim oleh `php spark toko:kirim-antrean-email`. */
    public static function queue(string $dedupeKey, string $to, string $subject, string $html): bool
    {
        try {
            (new EmailOutbox())->enqueue($dedupeKey, $to, $subject, $html);
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mengantrekan surel: ' . $e->getMessage());
            return false;
        }
    }
}
