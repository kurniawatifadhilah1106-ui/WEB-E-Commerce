<?php
declare(strict_types=1);

namespace App\Libraries;

/** Pemberitahuan keamanan ke pengguna. Isi tidak pernah memuat kata sandi, token, atau kode. */
final class SecurityNotifier
{
    public static function notify(int $userId, string $title, string $body): void
    {
        if ($userId < 1) {
            return;
        }
        Notifier::send($userId, 'keamanan', $title, $body);
    }
}
