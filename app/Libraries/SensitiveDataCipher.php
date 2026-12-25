<?php
declare(strict_types=1);
namespace App\Libraries;

/** Authenticated encryption for sensitive columns using a key kept outside the database. */
final class SensitiveDataCipher
{
    private static function key(?string $key=null): string
    {
        $raw=$key ?? (string)(getenv('TOKO_DATA_ENCRYPTION_KEY') ?: '');
        if(strlen($raw)===64&&ctype_xdigit($raw))$raw=hex2bin($raw)?:'';
        if(strlen($raw)!==32)throw new \RuntimeException('TOKO_DATA_ENCRYPTION_KEY harus 32 byte atau 64 karakter heksadesimal.');
        return $raw;
    }
    public static function encrypt(string $plain, ?string $key=null): string
    {
        $nonce=random_bytes(12);$tag='';$cipher=openssl_encrypt($plain,'aes-256-gcm',self::key($key),OPENSSL_RAW_DATA,$nonce,$tag);
        if($cipher===false)throw new \RuntimeException('Enkripsi data pribadi gagal.');
        return 'sv1:'.base64_encode($nonce.$tag.$cipher);
    }
    public static function decrypt(string $value, ?string $key=null): string
    {
        if(!str_starts_with($value,'sv1:'))throw new \InvalidArgumentException('Format ciphertext tidak dikenal.');
        $raw=base64_decode(substr($value,4),true);
        if($raw===false||strlen($raw)<28)throw new \InvalidArgumentException('Ciphertext tidak valid.');
        $plain=openssl_decrypt(substr($raw,28),'aes-256-gcm',self::key($key),OPENSSL_RAW_DATA,substr($raw,0,12),substr($raw,12,16));
        if($plain===false)throw new \RuntimeException('Ciphertext tidak dapat diverifikasi atau kunci salah.');
        return $plain;
    }

    public static function rotate(string $ciphertext,string $oldKey,string $newKey): string
    {
        return self::encrypt(self::decrypt($ciphertext,$oldKey),$newKey);
    }
}
