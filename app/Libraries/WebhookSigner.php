<?php
declare(strict_types=1);
namespace App\Libraries;
final class WebhookSigner
{
    public static function sign(string $payload, string $secret): string
    {
        if ($secret === '') throw new \InvalidArgumentException('Webhook secret kosong.');
        return 'sha256=' . hash_hmac('sha256', $payload, $secret);
    }
    public static function verify(string $payload, string $secret, string $signature): bool
    {
        return hash_equals(self::sign($payload, $secret), $signature);
    }
}
