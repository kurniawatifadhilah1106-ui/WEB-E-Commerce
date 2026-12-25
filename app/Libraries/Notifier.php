<?php
declare(strict_types=1);

namespace App\Libraries;

/** Pemberitahuan dalam aplikasi yang menghormati preferensi pengguna (keamanan selalu aktif). */
final class Notifier
{
    /** Pengaturan awal bila pengguna belum memilih. */
    public const DEFAULTS = ['keamanan' => true, 'pesanan' => true, 'promosi' => false, 'sistem' => true];

    public static function enabled(int $userId, string $type): bool
    {
        if ($type === 'keamanan') {
            return true;
        }
        $row = db_connect()->table('preferensi_pengguna')->select('nilai')->where(['pengguna_id' => $userId, 'kunci' => 'notif.' . $type])->get()->getRowArray();
        return $row === null ? (self::DEFAULTS[$type] ?? true) : $row['nilai'] === '1';
    }

    public static function send(int $userId, string $type, string $title, string $body): bool
    {
        if ($userId < 1 || !isset(self::DEFAULTS[$type]) || !self::enabled($userId, $type)) {
            return false;
        }
        try {
            db_connect()->table('notifikasi')->insert(['pengguna_id' => $userId, 'jenis' => $type, 'judul' => mb_substr($title, 0, 190), 'isi' => $body, 'created_at' => date('Y-m-d H:i:s')]);
            return true;
        } catch (\Throwable $e) {
            log_message('error', 'Gagal membuat notifikasi: ' . $e->getMessage());
            return false;
        }
    }

    public static function unreadCount(int $userId): int
    {
        return $userId < 1 ? 0 : (int) db_connect()->table('notifikasi')->where(['pengguna_id' => $userId, 'dibaca_pada' => null])->countAllResults();
    }
}
