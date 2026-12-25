<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

final class RotateSensitiveDataKey extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:rotasi-kunci-data';
    protected $description='Merotasi kunci data pribadi terenkripsi; perlu backup dan kunci lama/baru.';
    public function run(array $params)
    {
        $old=(string)(getenv('TOKO_OLD_DATA_ENCRYPTION_KEY')?:'');$new=(string)(getenv('TOKO_NEW_DATA_ENCRYPTION_KEY')?:'');
        if(strlen($old)<32||strlen($new)<32||hash_equals($old,$new)){CLI::error('Atur kunci lama dan kunci baru yang berbeda (minimal 32 karakter).');return;}
        $confirmation=CLI::prompt('Pastikan backup database sudah diverifikasi. Lanjutkan rotasi?', ['tidak','ya']);
        if($confirmation!=='ya'){CLI::write('Dibatalkan.');return;}
        $count=(new \App\Libraries\SensitiveProfileData())->rotateAll($old,$new);
        CLI::write("Ciphertext berhasil dirotasi: {$count}. Simpan kunci baru dengan aman dan jangan hapus kunci lama sebelum verifikasi.",'green');
    }
}
