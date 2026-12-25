<?php
declare(strict_types=1);
namespace App\Libraries;
use CodeIgniter\Database\BaseConnection;
final class NestedTransaction
{
    private int $depth=0;
    public function __construct(private BaseConnection $db){}
    public function begin(): void
    {
        if($this->depth===0)$this->db->transBegin();else $this->db->query('SAVEPOINT toko_sp_'.$this->depth); // sql-safe: $this->depth adalah integer internal, bukan masukan pengguna
        $this->depth++;
    }
    public function commit(): void
    {
        if($this->depth<1)throw new \LogicException('Tidak ada transaksi aktif.');
        $this->depth--;
        if($this->depth===0){if($this->db->transStatus()===false){$this->db->transRollback();throw new \RuntimeException('Transaksi gagal; rollback dilakukan.');}$this->db->transCommit();}
        else $this->db->query('RELEASE SAVEPOINT toko_sp_'.$this->depth); // sql-safe: $this->depth adalah integer internal, bukan masukan pengguna
    }
    public function rollback(): void
    {
        if($this->depth<1)throw new \LogicException('Tidak ada transaksi aktif.');
        $this->depth--;
        if($this->depth===0)$this->db->transRollback();else{$this->db->query('ROLLBACK TO SAVEPOINT toko_sp_'.$this->depth);$this->db->query('RELEASE SAVEPOINT toko_sp_'.$this->depth);$this->db->resetTransStatus();} // sql-safe: $this->depth adalah integer internal, bukan masukan pengguna
    }
    public function depth(): int{return $this->depth;}
}
