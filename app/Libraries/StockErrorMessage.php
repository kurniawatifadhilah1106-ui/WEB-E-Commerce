<?php
declare(strict_types=1);

namespace App\Libraries;

/** Memetakan kode galat procedure sp_reservasi_produk ke pesan yang ramah pengguna. */
final class StockErrorMessage
{
    public const MESSAGES = [
        'PESANAN_TIDAK_ADA' => 'Pesanan tidak ditemukan. Silakan ulangi dari keranjang.',
        'PRODUK_TIDAK_TERSEDIA' => 'Salah satu produk sudah tidak tersedia.',
        'JUMLAH_TIDAK_VALID' => 'Jumlah produk harus minimal 1.',
        'STOK_TIDAK_CUKUP' => 'Stok salah satu produk tidak mencukupi.',
    ];

    public static function forCode(string $code, string $fallback = ''): string
    {
        return self::MESSAGES[$code] ?? ($fallback !== '' ? $fallback : 'Reservasi stok gagal.');
    }
}
