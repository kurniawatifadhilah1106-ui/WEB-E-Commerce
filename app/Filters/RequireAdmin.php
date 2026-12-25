<?php
declare(strict_types=1);
namespace App\Filters;
use App\Libraries\Authorization;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
class RequireAdmin implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $loginCheck = (new RequireLogin())->before($request, $arguments);
        if ($loginCheck !== null) return $loginCheck;
        $auth = new Authorization();
        $userId = (int) session('user_id');
        $isAdmin = $auth->hasPermission($userId, 'produk.view') || $auth->hasPermission($userId, 'pesanan.view');
        if (!$isAdmin) return redirect()->to('/akun')->with('error','Anda tidak memiliki izin membuka halaman admin.');
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
