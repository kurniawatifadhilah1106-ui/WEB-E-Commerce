<?php
declare(strict_types=1);

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class RemindOverdueOrders extends BaseCommand
{
    protected $group = 'Toko Online';
    protected $name = 'toko:pengingat-tenggat';
    protected $description = 'Mengirim pengingat satu kali per hari untuk pesanan yang melewati batas pembayaran.';

    public function run(array $params)
    {
        $db = db_connect();
        $rows = $db->query('SELECT v.id, v.nomor, v.jam_terlambat, p.pengguna_id FROM vw_pesanan_terlambat v JOIN pesanan p ON p.id = v.id WHERE p.pengguna_id IS NOT NULL')->getResultArray();
        $sent = 0;
        $cutoff = date('Y-m-d H:i:s', time() - 86400);
        foreach ($rows as $r) {
            $already = $db->table('notifikasi')->where('pengguna_id', $r['pengguna_id'])->where('judul', 'Pesanan melewati batas pembayaran')->like('isi', $r['nomor'])->where('created_at >=', $cutoff)->countAllResults();
            if ($already) {
                continue;
            }
            if (\App\Libraries\Notifier::send((int) $r['pengguna_id'], 'pesanan', 'Pesanan melewati batas pembayaran', 'Pesanan ' . $r['nomor'] . ' sudah melewati batas pembayaran ' . (int) $r['jam_terlambat'] . ' jam. Segera lakukan pembayaran agar tidak dibatalkan otomatis.')) {
                $sent++;
            }
        }
        CLI::write("Pengingat terkirim: {$sent}", 'green');
    }
}
