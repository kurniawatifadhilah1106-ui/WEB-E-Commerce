<?php
namespace Config;
use CodeIgniter\Config\BaseConfig;
use CodeIgniter\Config\Filters as BaseFilters;
class Filters extends BaseFilters
{
    public array $aliases = [
        'csrf' => \CodeIgniter\Filters\CSRF::class,
        'forcehttps' => \CodeIgniter\Filters\ForceHTTPS::class,
        'pagecache' => \CodeIgniter\Filters\PageCache::class,
        'performance' => \CodeIgniter\Filters\PerformanceMetrics::class,
        'toolbar' => \CodeIgniter\Filters\DebugToolbar::class,
        'honeypot' => \CodeIgniter\Filters\Honeypot::class,
        'invalidchars' => \CodeIgniter\Filters\InvalidChars::class,
        'secureheaders' => \CodeIgniter\Filters\SecureHeaders::class,
        'session' => \App\Filters\RequireLogin::class,
        'admin' => \App\Filters\RequireAdmin::class,
        'permission' => \App\Filters\RequirePermission::class,
        'activity' => \App\Filters\ActivityLogger::class,
        'api-key' => \App\Filters\ApiKeyAuth::class,
    ];
    public array $globals = ['before' => ['csrf' => ['except' => ['api/*']], 'activity'], 'after' => ['activity','secureheaders','toolbar']];
    public array $methods = [];
    public array $filters = [];
}
