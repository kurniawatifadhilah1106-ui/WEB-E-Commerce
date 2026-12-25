<?php
declare(strict_types=1);
namespace Tests\Database;
use PHPUnit\Framework\TestCase;
class StoredBusinessLogicTest extends TestCase
{
    private function db()
    {
        if(getenv('TOKO_RUN_DB_TESTS')!=='1')$this->markTestSkipped('Set TOKO_RUN_DB_TESTS=1 setelah migration MySQL dijalankan.');
        return db_connect();
    }
    public function testDatabaseValidationFunctions(): void
    {
        $db=$this->db();$row=$db->query("SELECT fn_valid_email('member@example.com') AS valid_email,fn_valid_email('not-an-email') AS invalid_email,fn_total_item(1250,4) AS total_item,fn_harga_setelah_diskon(10000,2500) AS after_discount")->getRowArray();
        $this->assertSame('1',(string)$row['valid_email']);$this->assertSame('0',(string)$row['invalid_email']);$this->assertSame('5000',(string)$row['total_item']);$this->assertSame('7500',(string)$row['after_discount']);
    }
    public function testStoredProcedureRejectsInvalidPeriod(): void
    {
        $db=$this->db();$db->query('CALL sp_tutup_periode(2026,13,NULL,@ok,@message)');$row=$db->query('SELECT @ok AS ok,@message AS message')->getRowArray();$this->assertSame('0',(string)$row['ok']);
    }
    public function testAuditHashTriggerAndImmutability(): void
    {
        $db=$this->db();$db->transBegin();$db->table('audit_log')->insert(['pengguna_id'=>null,'aksi'=>'test_integrity','entitas'=>'test','entitas_id'=>null,'data_baru'=>'{}','terjadi_pada'=>date('Y-m-d H:i:s')]);$id=(int)$db->insertID();$hash=$db->table('audit_hash')->where('audit_id',$id)->get()->getRowArray();$this->assertNotEmpty($hash['hash_saat_ini']);
        try{$db->table('audit_log')->where('id',$id)->update(['aksi'=>'tampered']);$this->fail('Trigger seharusnya menolak UPDATE audit_log.');}catch(\Throwable $e){$this->assertNotEmpty($e->getMessage());}
        $db->transRollback();
    }

    public function testStoredReservationProcedureReturnsStructuredMissingProductError(): void
    {
        $db=$this->db();
        $db->query('CALL sp_reservasi_produk(999999999,999999999,1,NULL,@sp_ok,@sp_message,@sp_code)');
        $row=$db->query('SELECT @sp_ok AS ok,@sp_message AS message,@sp_code AS kode')->getRowArray();
        $this->assertSame('0',(string)$row['ok']);
        $this->assertSame('PESANAN_TIDAK_ADA',(string)$row['kode']);
    }

    public function testProductValidationTriggerRejectsInvalidPrice(): void
    {
        $db=$this->db();$db->transBegin();
        try {
            $db->table('produk')->insert(['slug'=>'test-invalid-'.bin2hex(random_bytes(4)),'nama_id'=>'Produk Uji Tidak Valid','harga'=>0,'stok'=>1,'aktif'=>1]);
            $this->fail('Trigger harus menolak harga nol.');
        } catch(\Throwable $e) {
            $this->assertNotEmpty($e->getMessage());
        } finally {
            $db->transRollback();
        }
    }

    public function testProductUpdateTriggerRejectsZeroPrice(): void
    {
        $db=$this->db();$db->transBegin();
        try {
            $suffix=bin2hex(random_bytes(4));
            $db->table('produk')->insert(['slug'=>'test-price-'.$suffix,'nama_id'=>'Produk Harga Uji','harga'=>1000,'stok'=>1,'aktif'=>1]);
            $id=(int)$db->insertID();
            try{$db->table('produk')->where('id',$id)->update(['harga'=>0]);$this->fail('Trigger harus menolak harga nol saat UPDATE.');}
            catch(\Throwable $e){$this->assertNotEmpty($e->getMessage());}
        } finally {$db->transRollback();}
    }

    public function testOrderItemInsertUpdatesOrderTotals(): void
    {
        $db=$this->db();$db->transBegin();
        try {
            $suffix=bin2hex(random_bytes(5));
            $db->table('pesanan')->insert([
                'nomor'=>'TEST-'.$suffix,'token'=>hash('sha256',$suffix),'nama'=>'Pembeli Uji','no_wa'=>'080000000000',
                'alamat'=>'Alamat uji','provinsi'=>'Lampung','kota'=>'Bandar Lampung','kecamatan'=>'Kedaton',
                'kurir'=>'TEST','subtotal'=>0,'diskon'=>0,'ongkir'=>0,'total'=>0,'status'=>'menunggu_pembayaran',
            ]);
            $orderId=(int)$db->insertID();
            $db->table('pesanan_item')->insert(['pesanan_id'=>$orderId,'produk_id'=>null,'nama_produk'=>'Item Uji','harga_satuan'=>2500,'jumlah'=>2,'subtotal'=>5000]);
            $order=$db->table('pesanan')->where('id',$orderId)->get()->getRowArray();
            $this->assertSame('5000',(string)$order['subtotal']);
            $this->assertSame('5000',(string)$order['total']);
            $db->table('pesanan_item')->where('pesanan_id',$orderId)->update(['jumlah'=>3,'subtotal'=>7500]);
            $order=$db->table('pesanan')->where('id',$orderId)->get()->getRowArray();
            $this->assertSame('7500',(string)$order['subtotal']);
            $this->assertSame('7500',(string)$order['total']);
            $db->table('pesanan_item')->where('pesanan_id',$orderId)->delete();
            $order=$db->table('pesanan')->where('id',$orderId)->get()->getRowArray();
            $this->assertSame('0',(string)$order['subtotal']);
            $this->assertSame('0',(string)$order['total']);
        } finally {
            $db->transRollback();
        }
    }


    public function testAiDailyQuotaIsReservedAtomically(): void
    {
        $db=$this->db();$db->transBegin();
        try {
            $suffix=bin2hex(random_bytes(5));
            $db->table('pengguna')->insert(['nama'=>'AI Quota Test','email'=>'quota-'.$suffix.'@example.test','password'=>password_hash('Test!12345A',PASSWORD_DEFAULT),'peran'=>'member','aktif'=>1]);
            $userId=(int)$db->insertID();
            $quota=new \App\Libraries\AiGovernance();
            $this->assertTrue($quota->consumeDailyQuota($userId,2));
            $this->assertTrue($quota->consumeDailyQuota($userId,2));
            $this->assertFalse($quota->consumeDailyQuota($userId,2));
            $row=$db->table('ai_kuota_harian')->where('pengguna_id',$userId)->get()->getRowArray();
            $this->assertSame('2',(string)$row['jumlah']);
        } finally {
            $db->transRollback();
        }
    }

    public function testDailySummaryEventIsInstalled(): void
    {
        $db=$this->db();
        $row=$db->query("SELECT COUNT(*) AS n FROM information_schema.EVENTS WHERE EVENT_SCHEMA=DATABASE() AND EVENT_NAME='ev_refresh_daily_sales'")->getRowArray();
        $this->assertSame('1',(string)$row['n']);
    }

    public function testProductFullTextIndexExists(): void
    {
        $db=$this->db();$row=$db->query("SELECT COUNT(*) AS n FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='produk' AND INDEX_NAME='ft_produk_search'")->getRowArray();
        $this->assertSame('1',(string)$row['n']);
    }

    public function testPublicProductViewIncludesHomepageSortColumn(): void
    {
        $db=$this->db();
        $row=$db->query("SELECT VIEW_DEFINITION FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vw_produk_publik'")->getRowArray();
        $this->assertNotEmpty($row);
        $this->assertStringContainsString('created_at',(string)$row['VIEW_DEFINITION']);
    }

    public function testPublicProductViewExists(): void
    {
        $db=$this->db();$row=$db->query("SELECT COUNT(*) AS n FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='vw_produk_publik'")->getRowArray();$this->assertSame('1',(string)$row['n']);
    }
}
