<?php
declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\HTTP\Files\UploadedFile;

/** Pemeriksa unggahan: tipe sebenarnya (isi berkas), ekstensi nama asli, dan ukuran. */
final class UploadGuard
{
    private const DANGEROUS = ['php', 'phtml', 'phar', 'php3', 'php4', 'php5', 'php7', 'phps', 'pht', 'exe', 'sh', 'bat', 'cmd', 'js', 'html', 'htm', 'svg', 'htaccess', 'jsp', 'asp', 'aspx', 'cgi', 'pl', 'py'];

    /** @return string|null pesan kesalahan, atau null bila berkas aman */
    public static function problem(?UploadedFile $file, array $mimes, array $extensions, int $maxBytes): ?string
    {
        if (!$file || !$file->isValid()) {
            return 'Berkas tidak valid.';
        }
        if ($file->getSize() > $maxBytes) {
            return 'Ukuran berkas melebihi batas.';
        }
        $parts = explode('.', strtolower($file->getClientName()));
        $ext = array_pop($parts);
        if (!in_array($ext, $extensions, true)) {
            return 'Ekstensi berkas tidak diizinkan.';
        }
        foreach ($parts as $inner) {
            if (in_array($inner, self::DANGEROUS, true)) {
                return 'Nama berkas mengandung ekstensi berbahaya.';
            }
        }
        if (!in_array($file->getMimeType(), $mimes, true)) {
            return 'Isi berkas tidak sesuai tipe yang diizinkan.';
        }
        return null;
    }
}
