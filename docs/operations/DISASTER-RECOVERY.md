# Rencana pemulihan bencana Toko Online

- **Penanggung jawab:** Admin Utama; pengganti: admin teknis yang ditunjuk.
- **Target awal:** RPO 24 jam untuk backup harian; RTO 4 jam sebagai sasaran latihan, bukan jaminan layanan.
- **Backup:** harian, kompresi gzip, checksum SHA-256, retensi 30 hari; salin salinan terenkripsi ke media/lokasi berbeda.
- **Pemicu:** kerusakan tabel, kehilangan host, ransomware, atau salah perubahan skema.
- **Langkah:** hentikan penulisan; dokumentasikan insiden; pilih backup terverifikasi; pulihkan ke host/database terisolasi; replay binlog bila tersedia; verifikasi hash audit dan jumlah baris; uji alur bisnis; minta persetujuan Admin Utama sebelum cutover.
- **Bukti latihan:** waktu mulai/selesai, checksum, jumlah tabel/baris, hasil uji smoke, kendala, dan tindakan koreksi.
- **Batasan:** backup di host yang sama bukan perlindungan bencana penuh. PITR dan pemulihan lintas host perlu diuji tersendiri.
