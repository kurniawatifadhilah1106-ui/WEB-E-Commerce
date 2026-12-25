# ERD inti Toko Online

Diagram berikut merangkum relasi inti; tabel audit, cache, antrean, referensi, dan operasional tambahan dijelaskan di `DATA-DICTIONARY.md`.

```mermaid
erDiagram
    PENGGUNA ||--o{ ALAMAT_MEMBER : memiliki
    PENGGUNA ||--o{ PESANAN : membuat
    PENGGUNA ||--o{ MEMBER_POIN : memperoleh
    PENGGUNA ||--o{ IDENTITAS_EKSTERNAL : menautkan
    PENGGUNA ||--o{ PERSETUJUAN_PRIVASI : menyetujui
    PENGGUNA ||--o{ PREFERENSI_NOTIFIKASI : mengatur
    PENGGUNA ||--o{ JADWAL_PESANAN_BERULANG : menjadwalkan
    PESANAN ||--|{ PESANAN_ITEM : memiliki
    PESANAN ||--o{ BUKTI_PEMBAYARAN : menerima
    PESANAN ||--o{ PERCAKAPAN : memiliki
    PESANAN ||--o{ RIWAYAT_STATUS_PESANAN : mencatat
    PESANAN ||--o{ PENGAJUAN_RETUR : dapat_mengajukan
    PESANAN ||--o{ MEMBER_POIN : menghasilkan
    PESANAN ||--o{ BERKAS_VERSI : menyimpan
    PRODUK ||--o{ PESANAN_ITEM : dirinci
    PRODUK ||--o{ PAKET_BUNDLING_ITEM : menjadi_isi
    PAKET_BUNDLING ||--o{ PAKET_BUNDLING_ITEM : berisi
    VOUCHER ||--o{ VOUCHER_PEMAKAIAN : digunakan
    PENGGUNA ||--o{ VOUCHER_PEMAKAIAN : menggunakan
    HADIAH_POIN ||--o{ PERMINTAAN_TUKAR_POIN : ditukar
    PENGGUNA ||--o{ PERMINTAAN_TUKAR_POIN : mengajukan
    JADWAL_PESANAN_BERULANG ||--o{ JADWAL_PESANAN_BERULANG_ITEM : berisi
    JADWAL_PESANAN_BERULANG ||--o{ JADWAL_PESANAN_BERULANG_LOG : menghasilkan
    PENGGUNA ||--o{ AUDIT_LOG : melakukan
    PENGGUNA ||--o{ AKTIVITAS_PENGGUNA : menjalankan
```

Relasi bersifat konseptual; constraint aktual mengikuti migration Laravel. Histori transaksi memakai snapshot nama/harga/kategori agar perubahan master produk tidak mengubah invoice lama. Data kontak pesanan disimpan terenkripsi; data analitik/audit menggunakan hash atau metadata yang telah disaring.
