<?php
declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\Debug\ExceptionHandler;
use CodeIgniter\Debug\ExceptionHandlerInterface;
use Config\Exceptions as ExceptionsConfig;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

/**
 * Mencatat setiap kesalahan tak tertangani ke tabel log_kesalahan (kode rujukan, lokasi berkas dan baris,
 * alamat, pengguna) lalu menampilkan halaman ramah yang hanya memuat kode rujukan.
 */
class ErrorLogHandler implements ExceptionHandlerInterface
{
    public static string $reference = '';
    private ExceptionHandler $inner;

    public function __construct(ExceptionsConfig $config)
    {
        $this->inner = new ExceptionHandler($config);
    }

    public function handle(Throwable $exception, RequestInterface $request, ResponseInterface $response, int $statusCode, int $exitCode): void
    {
        self::$reference = strtoupper(bin2hex(random_bytes(4)));
        if ($statusCode >= 500) {
            try {
                $db = db_connect();
                $isDb = $exception instanceof \mysqli_sql_exception || str_contains(get_class($exception), 'DatabaseException');
                $trace = [];
                foreach (array_slice($exception->getTrace(), 0, 6) as $t) {
                    $trace[] = (isset($t['file']) ? $this->relative($t['file']) . ':' . ($t['line'] ?? 0) : '[internal]') . ' ' . (($t['class'] ?? '') . ($t['type'] ?? '') . ($t['function'] ?? ''));
                }
                $db->table('log_kesalahan')->insert([
                    'kode' => self::$reference, 'kategori' => $isDb ? 'basis_data' : 'aplikasi', 'level' => $statusCode >= 500 ? 'critical' : 'error',
                    'jenis' => get_class($exception), 'pesan' => mb_substr($exception->getMessage(), 0, 1000),
                    'berkas' => $this->relative($exception->getFile()), 'baris' => $exception->getLine(),
                    'url' => mb_substr((string) ($request instanceof \CodeIgniter\HTTP\IncomingRequest ? $request->getUri()->getPath() : ''), 0, 500),
                    'metode' => $request instanceof \CodeIgniter\HTTP\IncomingRequest ? strtoupper($request->getMethod()) : null,
                    'pengguna_id' => session('user_id') ?: null, 'jejak' => implode("\n", $trace), 'created_at' => date('Y-m-d H:i:s'),
                ]);
            } catch (Throwable $inner) {
                log_message('error', 'Gagal menulis log_kesalahan: ' . $inner->getMessage());
            }
        }
        $this->inner->handle($exception, $request, $response, $statusCode, $exitCode);
    }

    private function relative(string $path): string
    {
        $root = rtrim(str_replace('\\', '/', ROOTPATH), '/') . '/';
        return str_replace($root, '', str_replace('\\', '/', $path));
    }
}
