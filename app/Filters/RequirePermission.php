<?php
declare(strict_types=1);
namespace App\Filters;
use App\Libraries\Authorization;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class RequirePermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (!session()->get('authenticated')) return redirect()->to('/masuk');
        $permission = (string) ($arguments[0] ?? '');
        if ($permission === '' || !(new Authorization())->hasPermission((int) session('user_id'), $permission)) {
            return service('response')->setStatusCode(403)->setBody('403 - Anda tidak memiliki izin untuk tindakan ini.');
        }
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
