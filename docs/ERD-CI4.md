# Diagram Relasi (ERD) Toko Online CI4

Dibuat otomatis dari skema `toko_ci4`: 91 tabel, 107 kunci asing. Setiap tabel memiliki kunci utama (PK).

```mermaid
erDiagram
    ai_embedding {
        bigint id PK
    }
    ai_evaluasi {
        bigint id PK
    }
    ai_function_call_log {
        bigint id PK
    }
    ai_kuota_harian {
        bigint id PK
    }
    ai_label_usulan {
        bigint id PK
    }
    ai_pemanggilan {
        bigint id PK
    }
    ai_persetujuan_tindakan {
        bigint id PK
    }
    ai_ringkasan_dokumen {
        bigint id PK
    }
    aktivitas_pengguna {
        bigint id PK
    }
    alamat_pengguna {
        bigint id PK
    }
    antrean_pekerjaan {
        bigint id PK
    }
    api_key {
        bigint id PK
    }
    audit_chain_lock {
        tinyint id PK
    }
    audit_hash {
        bigint id PK
    }
    audit_log {
        bigint id PK
    }
    audit_log_arsip {
        bigint id PK
    }
    backup_catalog {
        bigint id PK
    }
    berkas_pengguna {
        bigint id PK
    }
    bukti_pembayaran {
        bigint id PK
    }
    data_pribadi_terenkripsi {
        bigint id PK
    }
    denda_pesanan {
        bigint pesanan_id PK
    }
    email_outbox {
        bigint id PK
    }
    idempotensi_request {
        bigint id PK
    }
    identitas_eksternal {
        bigint id PK
    }
    izin {
        bigint id PK
    }
    izin_sementara {
        bigint id PK
    }
    kategori_produk {
        bigint id PK
    }
    keputusan_dokumen {
        bigint id PK
    }
    keranjang {
        bigint id PK
    }
    keranjang_item {
        bigint id PK
    }
    kode_pemulihan_2fa {
        bigint id PK
    }
    komentar_pesanan {
        bigint id PK
    }
    kurs_mata_uang {
        bigint id PK
    }
    lampiran_retur {
        bigint id PK
    }
    laporan_favorit {
        bigint id PK
    }
    laporan_terjadwal {
        bigint id PK
    }
    log_aplikasi {
        bigint id PK
    }
    log_kesalahan {
        bigint id PK
    }
    member_poin {
        bigint id PK
    }
    migrations {
        bigint id PK
    }
    mutasi_stok {
        bigint id PK
    }
    notifikasi {
        bigint id PK
    }
    pembayaran {
        bigint id PK
    }
    pengaturan_toko {
        bigint id PK
    }
    penggabungan_produk {
        bigint id PK
    }
    pengguna {
        bigint id PK
    }
    penggunaan_voucher {
        bigint id PK
    }
    pengguna_peran {
        bigint pengguna_id PK
        bigint peran_id PK
    }
    pengiriman {
        bigint id PK
    }
    peran {
        bigint id PK
    }
    perangkat_tepercaya {
        bigint id PK
    }
    peran_izin {
        bigint peran_id PK
        bigint izin_id PK
    }
    performance_fixture {
        bigint id PK
    }
    permintaan_ekspor_data {
        bigint id PK
    }
    permintaan_hapus_data {
        bigint id PK
    }
    permintaan_retur {
        bigint id PK
    }
    persetujuan_perubahan {
        bigint id PK
    }
    persetujuan_privasi {
        bigint id PK
    }
    perubahan_hak_akses {
        bigint id PK
    }
    pesanan {
        bigint id PK
    }
    pesanan_berulang {
        bigint id PK
    }
    pesanan_item {
        bigint id PK
    }
    preferensi_pengguna {
        bigint id PK
    }
    produk {
        bigint id PK
    }
    produk_foto {
        bigint id PK
    }
    produk_sumber_eksternal {
        bigint id PK
    }
    produk_versi {
        bigint id PK
    }
    query_slow_log {
        bigint id PK
    }
    referensi_kurir {
        varchar kode PK
    }
    referensi_satuan {
        varchar kode PK
    }
    referensi_status_pesanan {
        varchar kode PK
    }
    refund_ledger {
        bigint id PK
    }
    rekap_penjualan_harian {
        date tanggal PK
        bigint kategori_key PK
    }
    reservasi_stok {
        bigint id PK
    }
    retur_item {
        bigint id PK
    }
    riwayat_login {
        bigint id PK
    }
    riwayat_periode {
        bigint id PK
    }
    riwayat_status_akun {
        bigint id PK
    }
    riwayat_status_pesanan {
        bigint id PK
    }
    sesi_akun {
        bigint id PK
    }
    status_periode {
        bigint id PK
    }
    tautan_masuk {
        bigint id PK
    }
    terjemahan {
        bigint id PK
    }
    tinjauan_hak_akses {
        bigint id PK
    }
    token_pemulihan_sandi {
        bigint id PK
    }
    token_verifikasi_surel {
        bigint id PK
    }
    versi_berkas_pengguna {
        bigint id PK
    }
    video_unboxing {
        bigint id PK
    }
    voucher {
        bigint id PK
    }
    webhook {
        bigint id PK
    }
    webhook_delivery {
        bigint id PK
    }
    pengguna ||--o{ ai_embedding : "pengguna_id"
    pengguna ||--o{ ai_evaluasi : "dievaluasi_oleh"
    pengguna ||--o{ ai_function_call_log : "pengguna_id"
    pengguna ||--o{ ai_kuota_harian : "pengguna_id"
    pengguna ||--o{ ai_label_usulan : "pengoreksi_id"
    pengguna ||--o{ ai_pemanggilan : "pengguna_id"
    pengguna ||--o{ ai_persetujuan_tindakan : "diputuskan_oleh"
    pengguna ||--o{ ai_persetujuan_tindakan : "pengguna_id"
    pengguna ||--o{ ai_ringkasan_dokumen : "pengguna_id"
    pengguna ||--o{ aktivitas_pengguna : "pengguna_id"
    pengguna ||--o{ alamat_pengguna : "pengguna_id"
    pengguna ||--o{ api_key : "pengguna_id"
    audit_log ||--o| audit_hash : "audit_id"
    pengguna ||--o{ audit_log : "pengguna_id"
    pengguna ||--o{ berkas_pengguna : "pengguna_id"
    pesanan ||--o{ bukti_pembayaran : "pesanan_id"
    pengguna ||--o{ data_pribadi_terenkripsi : "pengguna_id"
    pesanan ||--o| denda_pesanan : "pesanan_id"
    pengguna ||--o{ idempotensi_request : "pengguna_id"
    pengguna ||--o{ identitas_eksternal : "pengguna_id"
    pengguna ||--o{ izin_sementara : "pengguna_id"
    izin ||--o{ izin_sementara : "izin_id"
    kategori_produk ||--o{ kategori_produk : "induk_id"
    pengguna ||--o{ keputusan_dokumen : "pelaku_id"
    pengguna ||--o{ keranjang : "pengguna_id"
    keranjang ||--o{ keranjang_item : "keranjang_id"
    produk ||--o{ keranjang_item : "produk_id"
    pengguna ||--o{ kode_pemulihan_2fa : "pengguna_id"
    pesanan ||--o{ komentar_pesanan : "pesanan_id"
    pengguna ||--o{ komentar_pesanan : "pengguna_id"
    komentar_pesanan ||--o{ komentar_pesanan : "parent_id"
    permintaan_retur ||--o{ lampiran_retur : "retur_id"
    pengguna ||--o{ laporan_favorit : "pengguna_id"
    pengguna ||--o{ laporan_terjadwal : "pengguna_id"
    pengguna ||--o{ log_kesalahan : "pengguna_id"
    pengguna ||--o{ member_poin : "pengguna_id"
    pesanan ||--o{ member_poin : "pesanan_id"
    produk ||--o{ mutasi_stok : "produk_id"
    pengguna ||--o{ mutasi_stok : "dibuat_oleh"
    pengguna ||--o{ notifikasi : "pengguna_id"
    pesanan ||--o{ pembayaran : "pesanan_id"
    pengguna ||--o{ pembayaran : "diverifikasi_oleh"
    produk ||--o{ penggabungan_produk : "produk_asal_id"
    produk ||--o{ penggabungan_produk : "produk_tujuan_id"
    pengguna ||--o{ penggabungan_produk : "digabung_oleh"
    pengguna ||--o{ pengguna : "atasan_id"
    voucher ||--o{ penggunaan_voucher : "voucher_id"
    pengguna ||--o{ penggunaan_voucher : "pengguna_id"
    pesanan ||--o{ penggunaan_voucher : "pesanan_id"
    pengguna ||--o{ pengguna_peran : "pengguna_id"
    peran ||--o{ pengguna_peran : "peran_id"
    referensi_kurir ||--o{ pengiriman : "kurir"
    pesanan ||--o| pengiriman : "pesanan_id"
    peran ||--o{ peran : "parent_id"
    pengguna ||--o{ perangkat_tepercaya : "pengguna_id"
    izin ||--o{ peran_izin : "izin_id"
    peran ||--o{ peran_izin : "peran_id"
    pengguna ||--o{ permintaan_ekspor_data : "pengguna_id"
    pengguna ||--o{ permintaan_hapus_data : "pengguna_id"
    pesanan ||--o{ permintaan_retur : "pesanan_id"
    pengguna ||--o{ persetujuan_perubahan : "pemohon_id"
    pengguna ||--o{ persetujuan_perubahan : "penyetuju_id"
    pengguna ||--o{ persetujuan_privasi : "pengguna_id"
    pengguna ||--o{ perubahan_hak_akses : "pelaku_id"
    pengguna ||--o{ perubahan_hak_akses : "target_pengguna_id"
    peran ||--o{ perubahan_hak_akses : "peran_id"
    izin ||--o{ perubahan_hak_akses : "izin_id"
    referensi_kurir ||--o{ pesanan : "kurir"
    pengguna ||--o{ pesanan : "pengguna_id"
    referensi_status_pesanan ||--o{ pesanan : "status"
    pengguna ||--o{ pesanan_berulang : "pengguna_id"
    pesanan ||--o{ pesanan_berulang : "pesanan_terakhir_id"
    pesanan ||--o{ pesanan_item : "pesanan_id"
    produk ||--o{ pesanan_item : "produk_id"
    pengguna ||--o{ preferensi_pengguna : "pengguna_id"
    kategori_produk ||--o{ produk : "kategori_id"
    referensi_satuan ||--o{ produk : "satuan_id"
    produk ||--o{ produk_foto : "produk_id"
    produk ||--o{ produk_sumber_eksternal : "produk_id"
    produk ||--o{ produk_versi : "produk_id"
    pengguna ||--o{ produk_versi : "diubah_oleh"
    permintaan_retur ||--o{ refund_ledger : "retur_id"
    pesanan ||--o{ refund_ledger : "pesanan_id"
    pengguna ||--o{ refund_ledger : "disetujui_oleh"
    pesanan ||--o{ reservasi_stok : "pesanan_id"
    produk ||--o{ reservasi_stok : "produk_id"
    permintaan_retur ||--o{ retur_item : "retur_id"
    pesanan_item ||--o{ retur_item : "pesanan_item_id"
    pengguna ||--o{ riwayat_login : "pengguna_id"
    pengguna ||--o{ riwayat_periode : "pelaku_id"
    pengguna ||--o{ riwayat_status_akun : "diubah_oleh"
    pengguna ||--o{ riwayat_status_akun : "pengguna_id"
    pengguna ||--o{ riwayat_status_pesanan : "diubah_oleh"
    pesanan ||--o{ riwayat_status_pesanan : "pesanan_id"
    pengguna ||--o{ sesi_akun : "pengguna_id"
    perangkat_tepercaya ||--o{ sesi_akun : "perangkat_id"
    pengguna ||--o{ status_periode : "dikunci_oleh"
    pengguna ||--o{ tautan_masuk : "pengguna_id"
    pengguna ||--o{ tinjauan_hak_akses : "pengguna_id"
    pengguna ||--o{ tinjauan_hak_akses : "reviewer_id"
    pengguna ||--o{ token_pemulihan_sandi : "pengguna_id"
    pengguna ||--o{ token_verifikasi_surel : "pengguna_id"
    berkas_pengguna ||--o{ versi_berkas_pengguna : "berkas_id"
    pengguna ||--o{ versi_berkas_pengguna : "dibuat_oleh"
    pesanan ||--o{ video_unboxing : "pesanan_id"
    pengguna ||--o{ video_unboxing : "pengguna_id"
    webhook ||--o{ webhook_delivery : "webhook_id"
```

## Tabel dan kunci utama

| Tabel | Kunci utama |
|---|---|
| ai_embedding | id |
| ai_evaluasi | id |
| ai_function_call_log | id |
| ai_kuota_harian | id |
| ai_label_usulan | id |
| ai_pemanggilan | id |
| ai_persetujuan_tindakan | id |
| ai_ringkasan_dokumen | id |
| aktivitas_pengguna | id |
| alamat_pengguna | id |
| antrean_pekerjaan | id |
| api_key | id |
| audit_chain_lock | id |
| audit_hash | id |
| audit_log | id |
| audit_log_arsip | id |
| backup_catalog | id |
| berkas_pengguna | id |
| bukti_pembayaran | id |
| data_pribadi_terenkripsi | id |
| denda_pesanan | pesanan_id |
| email_outbox | id |
| idempotensi_request | id |
| identitas_eksternal | id |
| izin | id |
| izin_sementara | id |
| kategori_produk | id |
| keputusan_dokumen | id |
| keranjang | id |
| keranjang_item | id |
| kode_pemulihan_2fa | id |
| komentar_pesanan | id |
| kurs_mata_uang | id |
| lampiran_retur | id |
| laporan_favorit | id |
| laporan_terjadwal | id |
| log_aplikasi | id |
| log_kesalahan | id |
| member_poin | id |
| migrations | id |
| mutasi_stok | id |
| notifikasi | id |
| pembayaran | id |
| pengaturan_toko | id |
| penggabungan_produk | id |
| pengguna | id |
| penggunaan_voucher | id |
| pengguna_peran | pengguna_id, peran_id |
| pengiriman | id |
| peran | id |
| perangkat_tepercaya | id |
| peran_izin | peran_id, izin_id |
| performance_fixture | id |
| permintaan_ekspor_data | id |
| permintaan_hapus_data | id |
| permintaan_retur | id |
| persetujuan_perubahan | id |
| persetujuan_privasi | id |
| perubahan_hak_akses | id |
| pesanan | id |
| pesanan_berulang | id |
| pesanan_item | id |
| preferensi_pengguna | id |
| produk | id |
| produk_foto | id |
| produk_sumber_eksternal | id |
| produk_versi | id |
| query_slow_log | id |
| referensi_kurir | kode |
| referensi_satuan | kode |
| referensi_status_pesanan | kode |
| refund_ledger | id |
| rekap_penjualan_harian | tanggal, kategori_key |
| reservasi_stok | id |
| retur_item | id |
| riwayat_login | id |
| riwayat_periode | id |
| riwayat_status_akun | id |
| riwayat_status_pesanan | id |
| sesi_akun | id |
| status_periode | id |
| tautan_masuk | id |
| terjemahan | id |
| tinjauan_hak_akses | id |
| token_pemulihan_sandi | id |
| token_verifikasi_surel | id |
| versi_berkas_pengguna | id |
| video_unboxing | id |
| voucher | id |
| webhook | id |
| webhook_delivery | id |
