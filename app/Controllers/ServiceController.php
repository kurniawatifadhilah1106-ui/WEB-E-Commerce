<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Libraries\PublicServiceCache;

final class ServiceController extends BaseController
{
    /** Kurs publik (mis. IDR ke USD) dari layanan eksternal dengan cache dan cadangan saat layanan mati. */
    public function publicRate()
    {
        $url = (string) (env('TOKO_PUBLIC_RATES_URL') ?: 'https://api.frankfurter.app/latest?from=IDR&to=USD');
        try {
            $result = (new PublicServiceCache())->getJson($url, 'public_rates', 600);
        } catch (\Throwable $e) {
            $result = ['data' => [], 'cached' => false, 'stale' => false, 'unavailable' => true];
        }
        return $this->response->setJSON($result);
    }
}
