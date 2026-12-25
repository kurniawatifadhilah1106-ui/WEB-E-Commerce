<?php
declare(strict_types=1);
namespace App\Libraries;

final class WebhookUrlGuard
{
    public static function isAllowed(string $url): bool
    {
        $parts=parse_url($url);
        if (filter_var(env('toko.webhookAllowInsecure', false), FILTER_VALIDATE_BOOLEAN) && is_array($parts) && in_array(strtolower((string)($parts['scheme']??'')),['http','https'],true) && !empty($parts['host'])) return true; // hanya untuk uji lokal
        if (!is_array($parts) || strtolower((string)($parts['scheme']??''))!=='https' || empty($parts['host'])) return false;
        if (isset($parts['user']) || isset($parts['pass'])) return false;
        $host=strtolower(rtrim((string)$parts['host'],'.'));
        if ($host==='localhost' || str_ends_with($host,'.localhost') || str_ends_with($host,'.local')) return false;
        if (filter_var($host,FILTER_VALIDATE_IP)) return self::isPublicIp($host);
        if (!function_exists('dns_get_record')) return false;
        $records=@dns_get_record($host,DNS_A|DNS_AAAA);
        if (!$records) return false;
        foreach($records as $record){$ip=$record['ip']??$record['ipv6']??null;if($ip && !self::isPublicIp($ip))return false;}
        return true;
    }
    private static function isPublicIp(string $ip): bool
    {
        return filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_NO_PRIV_RANGE|FILTER_FLAG_NO_RES_RANGE)!==false;
    }
}
