<?php
declare(strict_types=1);

namespace App\Libraries;

/** Menerbitkan peristiwa ke webhook aktif milik pengguna yang berlangganan peristiwa tersebut. */
final class WebhookPublisher
{
    public const EVENTS = ['pesanan.dibuat', 'pesanan.status'];

    public static function publish(int $userId, string $event, array $data): int
    {
        if ($userId < 1 || !in_array($event, self::EVENTS, true)) {
            return 0;
        }
        try {
            $db = db_connect();
            $count = 0;
            foreach ($db->table('webhook')->where(['pengguna_id' => $userId, 'aktif' => 1])->get()->getResultArray() as $w) {
                $events = json_decode((string) $w['peristiwa'], true) ?: [];
                if (!in_array($event, $events, true) && !in_array('*', $events, true)) {
                    continue;
                }
                $payload = json_encode(['id' => bin2hex(random_bytes(8)), 'event' => $event, 'created_at' => date('c'), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $db->query("INSERT INTO webhook_delivery(webhook_id,status,peristiwa,payload,percobaan,berikutnya,created_at) VALUES(?, 'menunggu', ?, ?, 0, NOW(), NOW())", [$w['id'], $event, $payload]);
                $count++;
            }
            return $count;
        } catch (\Throwable $e) {
            log_message('error', 'Gagal menerbitkan webhook: ' . $e->getMessage());
            return 0;
        }
    }
}
