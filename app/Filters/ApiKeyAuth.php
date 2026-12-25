<?php
declare(strict_types=1);
namespace App\Filters;
use App\Libraries\ApiKeyService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

final class ApiKeyAuth implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = (string) $request->getHeaderLine('Authorization');
        if (!preg_match('/^Bearer\s+(.+)$/i', $header, $m)) return service('response')->setStatusCode(401)->setJSON(['error'=>'unauthorized','message'=>'API key wajib dikirim.']);
        $key = (new ApiKeyService())->authenticate(trim($m[1]));
        if (!$key) return service('response')->setStatusCode(401)->setJSON(['error'=>'unauthorized','message'=>'API key tidak valid atau kedaluwarsa.']);
        $permission = $arguments[0] ?? null;
        if ($permission && !in_array($permission, $key['izin'], true)) return service('response')->setStatusCode(403)->setJSON(['error'=>'forbidden','message'=>'Izin API tidak mencukupi.']);
        $limit = max(1, (int) (env('toko.apiRateLimit') ?: 60));
        $window = (int) floor(time() / 60);
        $bucket = 'api_rate_' . (int) $key['id'] . '_' . $window;
        $cache = service('cache');
        $count = (int) ($cache->get($bucket) ?? 0);
        $retryAfter = 60 - (time() % 60);
        if ($count >= $limit) {
            return service('response')->setStatusCode(429)->setHeader('Retry-After', (string) $retryAfter)->setHeader('X-RateLimit-Limit', (string) $limit)->setHeader('X-RateLimit-Remaining', '0')->setJSON(['error'=>'rate_limited','message'=>"Batas {$limit} permintaan per menit tercapai.",'retry_after_seconds'=>$retryAfter]);
        }
        $cache->save($bucket, $count + 1, 90);
        $request->setGlobal('server', ['TOKO_API_USER_ID' => (string) $key['pengguna_id'], 'TOKO_API_KEY_ID' => (string) $key['id']]);
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
