# Aturan Kunci Asing (Foreign Key) Toko Online CI4

Dibuat otomatis dari skema `toko_ci4`: 107 kunci asing. Setiap baris menyebut aturan hapus dan ubah beserta alasannya.

| Tabel anak.kolom | Tabel induk.kolom | Saat induk dihapus | Alasan hapus | Saat induk diubah | Alasan ubah |
|---|---|---|---|---|---|
| ai_embedding.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_evaluasi.dievaluasi_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_function_call_log.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_kuota_harian.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_label_usulan.pengoreksi_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_pemanggilan.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_persetujuan_tindakan.diputuskan_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_persetujuan_tindakan.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| ai_ringkasan_dokumen.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| aktivitas_pengguna.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| alamat_pengguna.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| api_key.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| audit_hash.audit_id | audit_log.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| audit_log.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| berkas_pengguna.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| bukti_pembayaran.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| data_pribadi_terenkripsi.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| denda_pesanan.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| idempotensi_request.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| identitas_eksternal.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| izin_sementara.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| izin_sementara.izin_id | izin.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| kategori_produk.induk_id | kategori_produk.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| keputusan_dokumen.pelaku_id | pengguna.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| keranjang.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| keranjang_item.keranjang_id | keranjang.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| keranjang_item.produk_id | produk.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| kode_pemulihan_2fa.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| komentar_pesanan.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| komentar_pesanan.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| komentar_pesanan.parent_id | komentar_pesanan.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| lampiran_retur.retur_id | permintaan_retur.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| laporan_favorit.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| laporan_terjadwal.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| log_kesalahan.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| member_poin.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| member_poin.pesanan_id | pesanan.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| mutasi_stok.produk_id | produk.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| mutasi_stok.dibuat_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| notifikasi.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pembayaran.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pembayaran.diverifikasi_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| penggabungan_produk.produk_asal_id | produk.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| penggabungan_produk.produk_tujuan_id | produk.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| penggabungan_produk.digabung_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pengguna.atasan_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| penggunaan_voucher.voucher_id | voucher.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| penggunaan_voucher.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| penggunaan_voucher.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pengguna_peran.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pengguna_peran.peran_id | peran.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pengiriman.kurir | referensi_kurir.kode | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| pengiriman.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| peran.parent_id | peran.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| perangkat_tepercaya.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| peran_izin.izin_id | izin.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| peran_izin.peran_id | peran.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| permintaan_ekspor_data.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| permintaan_hapus_data.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| permintaan_retur.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| persetujuan_perubahan.pemohon_id | pengguna.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| persetujuan_perubahan.penyetuju_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| persetujuan_privasi.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| perubahan_hak_akses.pelaku_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| perubahan_hak_akses.target_pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| perubahan_hak_akses.peran_id | peran.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| perubahan_hak_akses.izin_id | izin.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pesanan.kurir | referensi_kurir.kode | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| pesanan.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pesanan.status | referensi_status_pesanan.kode | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| pesanan_berulang.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pesanan_berulang.pesanan_terakhir_id | pesanan.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pesanan_item.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| pesanan_item.produk_id | produk.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| preferensi_pengguna.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk.kategori_id | kategori_produk.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk.satuan_id | referensi_satuan.kode | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk_foto.produk_id | produk.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk_sumber_eksternal.produk_id | produk.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk_versi.produk_id | produk.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| produk_versi.diubah_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| refund_ledger.retur_id | permintaan_retur.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| refund_ledger.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| refund_ledger.disetujui_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| reservasi_stok.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| reservasi_stok.produk_id | produk.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| retur_item.retur_id | permintaan_retur.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| retur_item.pesanan_item_id | pesanan_item.id | RESTRICT | induk tidak boleh dihapus selama masih dipakai agar tidak ada data yatim | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| riwayat_login.pengguna_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| riwayat_periode.pelaku_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| riwayat_status_akun.diubah_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| riwayat_status_akun.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| riwayat_status_pesanan.diubah_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| riwayat_status_pesanan.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| sesi_akun.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| sesi_akun.perangkat_id | perangkat_tepercaya.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | CASCADE | perubahan nilai kunci induk otomatis diikuti anak |
| status_periode.dikunci_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| tautan_masuk.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| tinjauan_hak_akses.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| tinjauan_hak_akses.reviewer_id | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| token_pemulihan_sandi.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| token_verifikasi_surel.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| versi_berkas_pengguna.berkas_id | berkas_pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| versi_berkas_pengguna.dibuat_oleh | pengguna.id | SET NULL | jejak riwayat harus tetap ada walau induknya dihapus, kolom dikosongkan | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| video_unboxing.pesanan_id | pesanan.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| video_unboxing.pengguna_id | pengguna.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
| webhook_delivery.webhook_id | webhook.id | CASCADE | rincian/anak tidak bermakna tanpa induknya, jadi ikut dihapus bersama induk | RESTRICT | kunci induk tidak boleh diubah selama masih dipakai |
