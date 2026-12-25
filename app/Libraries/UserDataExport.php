<?php
declare(strict_types=1);
namespace App\Libraries;

/** Exports only the authenticated user's own profile, addresses, orders, and consent records. */
final class UserDataExport
{
    public function build(int $userId): array
    {
        if($userId<1)throw new \InvalidArgumentException('Pengguna tidak valid.');
        $db=db_connect();
        $profile=$db->table('pengguna')->select('id,nama,email,no_wa,created_at,email_verified_at')->where('id',$userId)->get()->getRowArray();
        if(!$profile)throw new \RuntimeException('Akun tidak ditemukan.');
        $orderIds=array_map('intval',array_column($db->table('pesanan')->select('id')->where('pengguna_id',$userId)->get()->getResultArray(),'id'));
        $returnIds=$orderIds?array_map('intval',array_column($db->table('permintaan_retur')->select('id')->whereIn('pesanan_id',$orderIds)->get()->getResultArray(),'id')):[];
        $encrypted=[];
        foreach($db->table('data_pribadi_terenkripsi')->where('pengguna_id',$userId)->get()->getResultArray() as $secret){
            $encrypted[$secret['field_key']]=SensitiveDataCipher::decrypt((string)$secret['ciphertext']);
        }
        return [
            'exported_at'=>date(DATE_ATOM),
            'profile'=>$profile,
            'encrypted_profile_data'=>$encrypted,
            'addresses'=>$db->table('alamat_pengguna')->where('pengguna_id',$userId)->get()->getResultArray(),
            'orders'=>$db->table('pesanan')->where('pengguna_id',$userId)->orderBy('created_at','DESC')->get()->getResultArray(),
            'order_items'=>$orderIds?$db->table('pesanan_item')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'order_status_history'=>$orderIds?$db->table('riwayat_status_pesanan')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'payments'=>$orderIds?$db->table('pembayaran')->select('id,pesanan_id,metode,provider_ref,nominal,status,catatan,created_at,updated_at')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'payment_proof_metadata'=>$orderIds?$db->table('bukti_pembayaran')->select('id,pesanan_id,mime,ukuran,created_at')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'refunds'=>$orderIds?$db->table('refund_ledger')->select('id,retur_id,pesanan_id,nominal,alasan,status,created_at')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'shipments'=>$orderIds?$db->table('pengiriman')->select('id,pesanan_id,kurir,no_resi,status,dikirim_pada,diterima_pada,created_at')->whereIn('pesanan_id',$orderIds)->get()->getResultArray():[],
            'returns'=>$returnIds?$db->table('permintaan_retur')->whereIn('id',$returnIds)->get()->getResultArray():[],
            'return_items'=>$returnIds?$db->table('retur_item')->whereIn('retur_id',$returnIds)->get()->getResultArray():[],
            'return_evidence'=>$returnIds?$db->table('lampiran_retur')->select('id,retur_id,mime,ukuran,created_at')->whereIn('retur_id',$returnIds)->get()->getResultArray():[],
            'unboxing_metadata'=>$db->table('video_unboxing')->select('id,pesanan_id,mime,ukuran,hapus_setelah,created_at')->where('pengguna_id',$userId)->get()->getResultArray(),
            'recurring_orders'=>$db->table('pesanan_berulang')->where('pengguna_id',$userId)->get()->getResultArray(),
            'voucher_usage'=>$db->table('penggunaan_voucher')->where('pengguna_id',$userId)->get()->getResultArray(),
            'comments'=>$db->table('komentar_pesanan')->where('pengguna_id',$userId)->get()->getResultArray(),
            'privacy_consents'=>$db->table('persetujuan_privasi')->where('pengguna_id',$userId)->get()->getResultArray(),
            'login_history'=>$db->table('riwayat_login')->select('identitas,ip_address,user_agent,berhasil,terjadi_pada')->where('pengguna_id',$userId)->orderBy('terjadi_pada','DESC')->limit(500)->get()->getResultArray(),
            'points'=>$db->table('member_poin')->where('pengguna_id',$userId)->get()->getResultArray(),
            'notifications'=>$db->table('notifikasi')->where('pengguna_id',$userId)->get()->getResultArray(),
            'preferences'=>$db->table('preferensi_pengguna')->where('pengguna_id',$userId)->get()->getResultArray(),
            'saved_reports'=>$db->table('laporan_favorit')->where('pengguna_id',$userId)->get()->getResultArray(),
            'files'=>$db->table('berkas_pengguna')->select('id,nama_asli,mime,ukuran,versi,created_at')->where('pengguna_id',$userId)->get()->getResultArray(),
            'api_keys'=>$db->table('api_key')->select('id,nama,izin,terakhir_dipakai,kedaluwarsa_pada,created_at')->where('pengguna_id',$userId)->get()->getResultArray(),
        ];
    }
}
