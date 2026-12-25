<?php
declare(strict_types=1);

namespace App\Database\MySQLiTz;

use CodeIgniter\Database\MySQLi\Connection as BaseConnection;

/**
 * Driver MySQLi yang menyamakan zona waktu sesi basis data dengan zona waktu aplikasi.
 * Tanpa ini NOW() di basis data (UTC pada banyak server) berbeda dengan waktu yang ditulis PHP,
 * sehingga riwayat, tenggat, dan reservasi dapat berselisih beberapa jam.
 */
class Connection extends BaseConnection
{
    public function connect(bool $persistent = false)
    {
        $result = parent::connect($persistent);
        if ($result && $this->mysqli instanceof \mysqli) {
            $this->mysqli->query("SET time_zone = '" . date('P') . "'");
        }
        return $result;
    }
}
