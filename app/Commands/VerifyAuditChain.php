<?php
declare(strict_types=1);
namespace App\Commands;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
class VerifyAuditChain extends BaseCommand
{
    protected $group='Toko Online';protected $name='toko:verifikasi-audit';protected $description='Memeriksa rantai hash audit untuk mendeteksi perubahan atau baris hilang.';
    public function run(array $params)
    {
        $result=\App\Libraries\AuditChain::check();$bad=count($result['rusak']);if($bad===0)CLI::write('Rantai hash audit valid ('.$result['total'].' baris).','green');else{CLI::error("Ditemukan {$bad} baris audit yang tidak cocok: ".implode(', ',array_map(static fn($r)=>'#'.$r['id'].' ('.$r['alasan'].')',$result['rusak'])));log_message('critical','Audit hash chain mismatch: '.$bad);}
    }
}
