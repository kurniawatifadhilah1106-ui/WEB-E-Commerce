<?php
namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

abstract class BaseController extends Controller
{
    protected $helpers = ['form', 'url'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
    }
    /** Mencatat ekspor data ke log audit (siapa, kapan, jenis ekspor). */
    protected function logExport(string $action): void
    {
        try {
            db_connect()->table('audit_log')->insert(['pengguna_id' => session('user_id') ?: null, 'aksi' => $action, 'entitas' => 'ekspor', 'data_baru' => json_encode(['query' => $this->request->getGet()], JSON_UNESCAPED_UNICODE), 'terjadi_pada' => date('Y-m-d H:i:s')]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat ekspor: ' . $e->getMessage());
        }
    }
}
