<?php
declare(strict_types=1);
namespace App\Libraries;

/** Read-only context builder that always scopes private records to the signed-in user. */
final class AiContextService
{
    public function answerableContext(int $userId, string $intent, array $arguments = []): array
    {
        if ($userId < 1) throw new \InvalidArgumentException('Pengguna harus masuk.');
        $db = db_connect();
        return match ($intent) {
            'my_recent_orders' => [
                'source' => 'pesanan',
                'rows' => $db->table('pesanan')->select('nomor,status,total,created_at,diterima_pada')
                    ->where('pengguna_id',$userId)->orderBy('created_at','DESC')->limit(10)->get()->getResultArray(),
            ],
            'my_order_status' => $this->orderStatus($db, $userId, (string) ($arguments['nomor'] ?? '')),
            'public_products' => [
                'source' => 'vw_produk_publik',
                'rows' => $db->table('vw_produk_publik')->select('nama_id,harga,harga_diskon,stok')
                    ->orderBy('nama_id')->limit(20)->get()->getResultArray(),
            ],
            default => throw new \InvalidArgumentException('Intent AI tidak terdaftar.'),
        };
    }

    private function orderStatus($db, int $userId, string $number): array
    {
        if ($number === '') throw new \InvalidArgumentException('Nomor pesanan wajib diisi.');
        $row = $db->table('pesanan')->select('nomor,status,total,created_at,diterima_pada')
            ->where(['pengguna_id'=>$userId,'nomor'=>$number])->get()->getRowArray();
        return ['source'=>'pesanan','rows'=>$row ? [$row] : []];
    }
}
