# Kamus Data Toko Online CI4

Dibuat otomatis dari skema `toko_ci4` oleh `scripts/gen_docs.py` (91 tabel). Jangan diedit manual; jalankan ulang skrip setelah migrasi.

Keterangan kolom: **Kunci** PK = kunci utama, UNI = nilai unik, MUL = indeks/kunci asing. **Boleh kosong** = NULL diizinkan.

## ai_embedding

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis_dokumen` | varchar(60) | Tidak | - | - | contoh |
| `dokumen_id` | bigint(20) unsigned | Tidak | - | - | 1 |
| `model` | varchar(100) | Tidak | - | - | contoh |
| `hash_konten` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `vektor` | longtext | Tidak | - | - | Contoh teks keterangan |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## ai_evaluasi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `fitur` | varchar(100) | Tidak | - | - | contoh |
| `kasus_uji` | varchar(190) | Tidak | - | - | contoh |
| `skor` | decimal(5,2) | Tidak | - | - | 12.50 |
| `model_version` | varchar(100) | Tidak | 'baseline' | - | contoh |
| `catatan` | text | Ya | NULL | - | Contoh teks keterangan |
| `dievaluasi_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## ai_function_call_log

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `nama_fungsi` | varchar(80) | Tidak | - | - | Serum Vitamin C |
| `hash_parameter` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `status` | enum('berhasil','ditolak','gagal') | Tidak | - | - | berhasil |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## ai_kuota_harian

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `tanggal` | date | Tidak | - | - | 2026-11-15 |
| `jumlah` | int(10) unsigned | Tidak | 0 | - | 5 |
| `batas` | int(10) unsigned | Tidak | - | - | 5 |
| `diperbarui_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## ai_label_usulan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `jenis_entitas` | varchar(60) | Tidak | - | MUL | contoh |
| `entitas_id` | bigint(20) unsigned | Tidak | - | - | 1 |
| `label_usulan` | varchar(120) | Tidak | - | - | contoh |
| `label_final` | varchar(120) | Ya | NULL | - | contoh |
| `status` | enum('menunggu','diterima','dikoreksi','ditolak') | Tidak | 'menunggu' | - | menunggu |
| `pengoreksi_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `alasan_koreksi` | varchar(500) | Ya | NULL | - | contoh |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `corrected_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## ai_pemanggilan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `fitur` | varchar(100) | Tidak | - | - | contoh |
| `input_hash` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `output_hash` | char(64) | Ya | NULL | - | a3f5c9e1b27d... |
| `token_input` | int(11) | Ya | NULL | - | a3f5c9e1b27d... |
| `token_output` | int(11) | Ya | NULL | - | a3f5c9e1b27d... |
| `biaya` | decimal(12,4) | Ya | NULL | - | 12.50 |
| `status` | varchar(30) | Tidak | - | - | menunggu_pembayaran |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## ai_persetujuan_tindakan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `tindakan` | varchar(100) | Tidak | - | - | contoh |
| `hash_payload` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `tingkat_risiko` | varchar(20) | Tidak | - | - | contoh |
| `status` | enum('menunggu','disetujui','ditolak') | Tidak | 'menunggu' | MUL | menunggu |
| `alasan` | text | Ya | NULL | - | Contoh teks keterangan |
| `diputuskan_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `diputuskan_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## ai_ringkasan_dokumen

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis_dokumen` | varchar(60) | Tidak | - | - | contoh |
| `dokumen_id` | bigint(20) unsigned | Tidak | - | - | 1 |
| `hash_konten` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `ringkasan` | mediumtext | Tidak | - | - | Contoh teks keterangan |
| `umpan_balik` | enum('tepat','kurang_tepat') | Ya | NULL | - | tepat |
| `dibuat_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `diperbarui_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## aktivitas_pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `metode` | varchar(10) | Tidak | - | - | contoh |
| `path` | varchar(255) | Tidak | - | MUL | contoh |
| `status_http` | smallint(6) | Tidak | - | - | 5 |
| `ip_address` | varchar(45) | Ya | NULL | - | 127.0.0.1 |
| `user_agent` | varchar(255) | Ya | NULL | - | contoh |
| `created_at` | datetime | Tidak | current_timestamp() | MUL | 2026-11-15 10:00:00 |

## alamat_pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `label` | varchar(60) | Tidak | - | - | contoh |
| `nama_penerima` | varchar(150) | Tidak | - | - | Serum Vitamin C |
| `no_wa` | varchar(30) | Tidak | - | - | 081234567890 |
| `alamat` | text | Tidak | - | - | Contoh teks keterangan |
| `provinsi` | varchar(100) | Tidak | - | - | contoh |
| `kota` | varchar(100) | Tidak | - | - | contoh |
| `kecamatan` | varchar(100) | Tidak | - | - | contoh |
| `kode_pos` | varchar(10) | Ya | NULL | - | produk.view |
| `utama` | tinyint(1) | Tidak | 0 | - | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## antrean_pekerjaan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `jenis` | varchar(100) | Tidak | - | - | contoh |
| `payload` | longtext | Tidak | - | - | {"kunci":"nilai"} |
| `status` | enum('menunggu','diproses','selesai','gagal') | Tidak | 'menunggu' | MUL | menunggu |
| `percobaan` | smallint(6) | Tidak | 0 | - | 5 |
| `tersedia_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `terkunci_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `pesan_gagal` | text | Ya | NULL | - | Contoh teks keterangan |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## api_key

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `nama` | varchar(100) | Tidak | - | - | Serum Vitamin C |
| `key_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `izin` | longtext | Ya | NULL | - | Contoh teks keterangan |
| `terakhir_dipakai` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `kedaluwarsa_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## audit_chain_lock

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | tinyint(3) unsigned | Tidak | - | PRI | 1 |
| `versi` | bigint(20) unsigned | Tidak | 0 | - | 5 |

## audit_hash

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `audit_id` | bigint(20) unsigned | Tidak | - | UNI | 1 |
| `hash_sebelumnya` | char(64) | Ya | NULL | - | a3f5c9e1b27d... |
| `hash_saat_ini` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## audit_log

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `aksi` | varchar(100) | Tidak | - | - | contoh |
| `entitas` | varchar(100) | Tidak | - | MUL | contoh |
| `entitas_id` | bigint(20) unsigned | Ya | NULL | - | 1 |
| `data_lama` | longtext | Ya | NULL | - | Contoh teks keterangan |
| `data_baru` | longtext | Ya | NULL | - | Contoh teks keterangan |
| `terjadi_pada` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## audit_log_arsip

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `audit_id` | bigint(20) unsigned | Tidak | - | UNI | 1 |
| `data_audit` | longtext | Tidak | - | - | Contoh teks keterangan |
| `hash_sebelumnya` | char(64) | Ya | NULL | - | a3f5c9e1b27d... |
| `hash_arsip` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `diarsipkan_pada` | datetime | Tidak | - | MUL | 2026-11-15 10:00:00 |

## backup_catalog

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `nama_berkas` | varchar(255) | Tidak | - | - | Serum Vitamin C |
| `lokasi` | varchar(500) | Tidak | - | - | contoh |
| `sha256` | char(64) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `status` | enum('berhasil','gagal') | Tidak | - | - | berhasil |
| `dibuat_pada` | datetime | Tidak | - | MUL | 2026-11-15 10:00:00 |

## berkas_pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `nama_asli` | varchar(255) | Tidak | - | - | Serum Vitamin C |
| `path_acak` | varchar(255) | Tidak | - | - | contoh |
| `mime` | varchar(100) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `versi` | int(10) unsigned | Tidak | 1 | - | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## bukti_pembayaran

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `berkas` | varchar(255) | Tidak | - | - | contoh |
| `mime` | varchar(100) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## data_pribadi_terenkripsi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `field_key` | varchar(60) | Tidak | - | - | contoh |
| `ciphertext` | mediumtext | Tidak | - | - | Contoh teks keterangan |
| `key_version` | varchar(20) | Tidak | 'v1' | - | contoh |
| `updated_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## denda_pesanan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `pesanan_id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `jam_terlambat` | int(10) unsigned | Tidak | - | - | 5 |
| `nominal` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `dihitung_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## email_outbox

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `dedupe_key` | varchar(120) | Tidak | - | UNI | contoh |
| `recipient` | varchar(190) | Tidak | - | - | contoh |
| `subject` | varchar(190) | Tidak | - | - | contoh |
| `body_html` | mediumtext | Tidak | - | - | Contoh teks keterangan |
| `status` | enum('menunggu','diproses','terkirim','gagal') | Tidak | 'menunggu' | MUL | menunggu |
| `attempts` | smallint(5) unsigned | Tidak | 0 | - | 5 |
| `available_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `sent_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `last_error` | text | Ya | NULL | - | Contoh teks keterangan |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## idempotensi_request

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `request_key` | char(64) | Tidak | - | - | contoh |
| `operasi` | varchar(80) | Tidak | - | - | contoh |
| `hasil` | longtext | Tidak | - | - | Contoh teks keterangan |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## identitas_eksternal

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `penyedia` | varchar(30) | Tidak | - | MUL | contoh |
| `id_penyedia` | varchar(190) | Tidak | - | - | contoh |
| `email` | varchar(190) | Ya | NULL | - | budi@example.com |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## izin

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode` | varchar(100) | Tidak | - | UNI | produk.view |
| `nama` | varchar(150) | Tidak | - | - | Serum Vitamin C |

## izin_sementara

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `izin_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `berlaku_mulai` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `berakhir_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `dicabut_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## kategori_produk

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `induk_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `nama` | varchar(120) | Tidak | - | - | Serum Vitamin C |
| `slug` | varchar(150) | Tidak | - | UNI | serum-vitamin-c |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `deleted_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## keputusan_dokumen

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `jenis` | enum('retur','pembayaran','perubahan_hak') | Tidak | - | MUL | retur |
| `dokumen_id` | bigint(20) unsigned | Tidak | - | - | 1 |
| `tingkat` | tinyint(3) unsigned | Tidak | 1 | - | 5 |
| `keputusan` | enum('setuju','tolak') | Tidak | - | - | setuju |
| `alasan` | varchar(255) | Tidak | - | - | contoh |
| `pelaku_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## keranjang

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `session_key` | char(64) | Tidak | - | UNI | contoh |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## keranjang_item

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `keranjang_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jumlah` | int(10) unsigned | Tidak | - | - | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## kode_pemulihan_2fa

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `kode_hash` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `digunakan_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## komentar_pesanan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `parent_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `isi` | text | Tidak | - | - | Contoh teks keterangan |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## kurs_mata_uang

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode_asal` | char(3) | Tidak | - | MUL | produk.view |
| `kode_tujuan` | char(3) | Tidak | - | - | produk.view |
| `kurs` | decimal(18,6) | Tidak | - | - | 12.50 |
| `berlaku_mulai` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `berlaku_sampai` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## lampiran_retur

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `retur_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `berkas` | varchar(255) | Tidak | - | - | contoh |
| `mime` | varchar(100) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## laporan_favorit

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `nama` | varchar(150) | Tidak | - | - | Serum Vitamin C |
| `parameter` | longtext | Ya | NULL | - | {"kunci":"nilai"} |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## laporan_terjadwal

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis` | varchar(100) | Tidak | - | - | contoh |
| `frekuensi` | varchar(30) | Tidak | - | - | contoh |
| `penerima_email` | varchar(190) | Tidak | - | - | budi@example.com |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |
| `berikutnya` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## log_aplikasi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `tingkat` | varchar(20) | Tidak | - | MUL | contoh |
| `pesan` | text | Tidak | - | - | Contoh teks keterangan |
| `konteks` | longtext | Ya | NULL | - | {"kunci":"nilai"} |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## log_kesalahan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode` | char(8) | Tidak | - | UNI | produk.view |
| `kategori` | enum('aplikasi','basis_data') | Tidak | 'aplikasi' | - | aplikasi |
| `level` | enum('warning','error','critical') | Tidak | 'error' | - | warning |
| `jenis` | varchar(190) | Tidak | - | - | contoh |
| `pesan` | varchar(1000) | Tidak | - | - | contoh |
| `berkas` | varchar(255) | Tidak | - | - | contoh |
| `baris` | int(10) unsigned | Tidak | - | - | 5 |
| `url` | varchar(500) | Ya | NULL | - | contoh |
| `metode` | varchar(10) | Ya | NULL | - | contoh |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `jejak` | text | Ya | NULL | - | Contoh teks keterangan |
| `created_at` | datetime | Tidak | current_timestamp() | MUL | 2026-11-15 10:00:00 |

## member_poin

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pesanan_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `jumlah` | int(11) | Tidak | - | - | 5 |
| `jenis` | varchar(30) | Tidak | - | - | contoh |
| `didapat_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `hangus_pada` | datetime | Ya | NULL | MUL | 2026-11-15 10:00:00 |
| `keterangan` | varchar(255) | Ya | NULL | - | contoh |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## migrations

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `version` | varchar(255) | Tidak | - | - | contoh |
| `class` | varchar(255) | Tidak | - | - | contoh |
| `group` | varchar(255) | Tidak | - | - | contoh |
| `namespace` | varchar(255) | Tidak | - | - | contoh |
| `time` | int(11) | Tidak | - | - | 5 |
| `batch` | int(11) unsigned | Tidak | - | - | 5 |

## mutasi_stok

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis` | enum('masuk','keluar','reservasi','lepas_reservasi','penyesuaian','retur') | Tidak | - | - | masuk |
| `jumlah` | int(11) | Tidak | - | - | 5 |
| `stok_sebelum` | int(11) | Tidak | - | - | 5 |
| `stok_sesudah` | int(11) | Tidak | - | - | 5 |
| `referensi` | varchar(100) | Ya | NULL | - | contoh |
| `catatan` | text | Ya | NULL | - | Contoh teks keterangan |
| `dibuat_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## notifikasi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `judul` | varchar(190) | Tidak | - | - | contoh |
| `isi` | text | Ya | NULL | - | Contoh teks keterangan |
| `dibaca_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## pembayaran

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `metode` | varchar(40) | Tidak | - | - | contoh |
| `provider_ref` | varchar(190) | Ya | NULL | - | contoh |
| `nominal` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `status` | enum('menunggu','dibayar','ditolak','dikembalikan') | Tidak | 'menunggu' | MUL | menunggu |
| `bukti` | varchar(255) | Ya | NULL | - | contoh |
| `diverifikasi_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `catatan` | text | Ya | NULL | - | Contoh teks keterangan |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## pengaturan_toko

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kunci` | varchar(100) | Tidak | - | UNI | contoh |
| `nilai` | text | Ya | NULL | - | Contoh teks keterangan |
| `grup` | varchar(50) | Tidak | 'umum' | - | contoh |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## penggabungan_produk

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `produk_asal_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `produk_tujuan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `digabung_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `detail` | longtext | Ya | NULL | - | {"kunci":"nilai"} |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `nama` | varchar(150) | Tidak | - | - | Serum Vitamin C |
| `email` | varchar(190) | Tidak | - | UNI | budi@example.com |
| `username` | varchar(60) | Ya | NULL | UNI | contoh |
| `password` | varchar(255) | Ya | NULL | - | $2y$10$abc...(hash) |
| `no_wa` | varchar(30) | Ya | NULL | - | 081234567890 |
| `peran` | varchar(60) | Tidak | 'member' | - | contoh |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |
| `gagal_login` | tinyint(3) unsigned | Tidak | 0 | - | 5 |
| `terkunci_sampai` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `email_verified_at` | datetime | Ya | NULL | - | budi@example.com |
| `two_factor_secret` | text | Ya | NULL | - | Contoh teks keterangan |
| `totp_langkah_terakhir` | bigint(20) | Ya | NULL | - | 5 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `deleted_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `kata_sandi_diatur` | tinyint(1) | Tidak | 1 | - | 1 |
| `atasan_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |

## penggunaan_voucher

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `voucher_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `diskon` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## pengguna_peran

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `pengguna_id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `peran_id` | bigint(20) unsigned | Tidak | - | PRI | 1 |

## pengiriman

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | UNI | 1 |
| `kurir` | varchar(40) | Tidak | - | MUL | contoh |
| `no_resi` | varchar(120) | Ya | NULL | - | contoh |
| `status` | varchar(40) | Tidak | 'diproses' | - | menunggu_pembayaran |
| `dikirim_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `diterima_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## peran

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode` | varchar(60) | Tidak | - | UNI | produk.view |
| `nama` | varchar(100) | Tidak | - | - | Serum Vitamin C |
| `parent_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## perangkat_tepercaya

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `token_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `nama_perangkat` | varchar(190) | Ya | NULL | - | Serum Vitamin C |
| `terakhir_dipakai` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `kedaluwarsa_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## peran_izin

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `peran_id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `izin_id` | bigint(20) unsigned | Tidak | - | PRI | 1 |

## performance_fixture

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode` | varchar(40) | Tidak | - | UNI | produk.view |
| `payload` | varchar(255) | Tidak | - | - | {"kunci":"nilai"} |
| `created_at` | datetime | Tidak | - | MUL | 2026-11-15 10:00:00 |

## permintaan_ekspor_data

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `status` | enum('menunggu','diproses','selesai','gagal','kedaluwarsa') | Tidak | 'menunggu' | - | menunggu |
| `berkas` | varchar(255) | Ya | NULL | - | contoh |
| `kedaluwarsa_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `selesai_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## permintaan_hapus_data

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `status` | enum('menunggu','diproses','selesai','ditolak') | Tidak | 'menunggu' | MUL | menunggu |
| `diajukan_pada` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |
| `batas_waktu` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `selesai_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `catatan` | varchar(255) | Ya | NULL | - | contoh |

## permintaan_retur

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis` | varchar(30) | Tidak | - | - | contoh |
| `alasan` | text | Tidak | - | - | Contoh teks keterangan |
| `status` | varchar(30) | Tidak | 'diajukan' | - | menunggu_pembayaran |
| `alasan_keputusan` | text | Ya | NULL | - | Contoh teks keterangan |
| `nominal_refund` | bigint(20) unsigned | Ya | NULL | - | 150000 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## persetujuan_perubahan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pemohon_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `penyetuju_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `jenis` | varchar(100) | Tidak | - | - | contoh |
| `referensi_id` | bigint(20) unsigned | Ya | NULL | - | 1 |
| `payload` | longtext | Tidak | - | - | {"kunci":"nilai"} |
| `status` | enum('menunggu','disetujui','ditolak') | Tidak | 'menunggu' | - | menunggu |
| `alasan` | text | Ya | NULL | - | Contoh teks keterangan |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## persetujuan_privasi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jenis` | varchar(60) | Tidak | - | - | contoh |
| `versi` | varchar(30) | Tidak | - | - | contoh |
| `disetujui_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `ditarik_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## perubahan_hak_akses

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pelaku_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `target_pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `peran_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `izin_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `aksi` | varchar(40) | Tidak | - | - | contoh |
| `detail` | longtext | Ya | NULL | - | {"kunci":"nilai"} |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## pesanan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `nomor` | varchar(60) | Tidak | - | UNI | ORD-20261115-FA17D91A |
| `token` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `nama` | varchar(150) | Tidak | - | - | Serum Vitamin C |
| `no_wa` | varchar(30) | Tidak | - | - | 081234567890 |
| `alamat` | text | Tidak | - | - | Contoh teks keterangan |
| `provinsi` | varchar(100) | Tidak | - | - | contoh |
| `kota` | varchar(100) | Tidak | - | - | contoh |
| `kecamatan` | varchar(100) | Tidak | - | - | contoh |
| `kode_pos` | varchar(10) | Ya | NULL | - | produk.view |
| `kurir` | varchar(50) | Tidak | - | MUL | contoh |
| `catatan` | varchar(200) | Ya | NULL | - | contoh |
| `subtotal` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `diskon` | bigint(20) unsigned | Tidak | 0 | - | 150000 |
| `ongkir` | bigint(20) unsigned | Ya | NULL | - | 150000 |
| `total` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `status` | varchar(40) | Tidak | - | MUL | menunggu_pembayaran |
| `jatuh_tempo` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `batas_waktu` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `resi` | varchar(100) | Ya | NULL | - | contoh |
| `tanggal_resi` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `diterima_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## pesanan_berulang

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `detail` | longtext | Tidak | - | - | {"kunci":"nilai"} |
| `interval_hari` | smallint(5) unsigned | Tidak | - | - | 5 |
| `berikutnya` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `aktif` | tinyint(1) | Tidak | 1 | MUL | 1 |
| `pesanan_terakhir_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## pesanan_item

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `produk_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `nama_produk` | varchar(190) | Tidak | - | - | Serum Vitamin C |
| `harga_satuan` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `jumlah` | int(10) unsigned | Tidak | - | - | 5 |
| `subtotal` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## preferensi_pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `kunci` | varchar(100) | Tidak | - | - | contoh |
| `nilai` | text | Ya | NULL | - | Contoh teks keterangan |

## produk

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kategori_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `slug` | varchar(190) | Tidak | - | UNI | serum-vitamin-c |
| `nama_id` | varchar(190) | Tidak | - | MUL | Serum Vitamin C |
| `nama_en` | varchar(190) | Ya | NULL | - | Serum Vitamin C |
| `deskripsi_id` | text | Ya | NULL | - | 1 |
| `deskripsi_en` | text | Ya | NULL | - | Contoh teks keterangan |
| `kandungan` | text | Ya | NULL | - | Contoh teks keterangan |
| `cara_pakai` | text | Ya | NULL | - | Contoh teks keterangan |
| `bpom` | varchar(100) | Ya | NULL | - | contoh |
| `harga` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `harga_diskon` | bigint(20) unsigned | Ya | NULL | - | 150000 |
| `stok` | int(10) unsigned | Tidak | 0 | - | 5 |
| `preorder` | tinyint(1) | Tidak | 0 | - | 1 |
| `aktif` | tinyint(1) | Tidak | 1 | MUL | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `deleted_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `satuan_id` | varchar(20) | Ya | NULL | MUL | 1 |

## produk_foto

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `berkas` | varchar(255) | Tidak | - | - | contoh |
| `urutan` | smallint(5) unsigned | Tidak | 0 | - | 5 |
| `jenis` | varchar(30) | Tidak | 'produk' | - | contoh |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## produk_sumber_eksternal

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `sumber` | varchar(80) | Tidak | - | MUL | contoh |
| `external_id` | varchar(190) | Tidak | - | - | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `payload_hash` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `diimpor_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## produk_versi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `data_lama` | longtext | Tidak | - | - | Contoh teks keterangan |
| `alasan` | varchar(255) | Ya | NULL | - | contoh |
| `diubah_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## query_slow_log

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `fingerprint` | char(64) | Tidak | - | - | contoh |
| `durasi_ms` | decimal(12,3) | Tidak | - | MUL | 12.50 |
| `path` | varchar(255) | Ya | NULL | - | contoh |
| `terjadi_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## referensi_kurir

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `kode` | varchar(40) | Tidak | - | PRI | produk.view |
| `nama` | varchar(100) | Tidak | - | - | Serum Vitamin C |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |

## referensi_satuan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `kode` | varchar(20) | Tidak | - | PRI | produk.view |
| `nama` | varchar(80) | Tidak | - | - | Serum Vitamin C |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |

## referensi_status_pesanan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `kode` | varchar(40) | Tidak | - | PRI | produk.view |
| `nama` | varchar(100) | Tidak | - | - | Serum Vitamin C |
| `urutan` | smallint(6) | Tidak | - | - | 5 |
| `terminal` | tinyint(1) | Tidak | 0 | - | 1 |

## refund_ledger

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `retur_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `nominal` | bigint(20) unsigned | Tidak | - | - | 150000 |
| `alasan` | text | Tidak | - | - | Contoh teks keterangan |
| `disetujui_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `status` | enum('disetujui','dibayar','dibatalkan') | Tidak | 'disetujui' | - | disetujui |
| `bukti_transfer` | varchar(255) | Ya | NULL | - | contoh |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## rekap_penjualan_harian

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `tanggal` | date | Tidak | - | PRI | 2026-11-15 |
| `kategori_key` | bigint(20) unsigned | Tidak | 0 | PRI | 5 |
| `kategori_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `kategori_nama` | varchar(120) | Tidak | 'Tanpa kategori' | - | contoh |
| `jumlah_pesanan` | int(10) unsigned | Tidak | 0 | - | 5 |
| `jumlah_item` | int(10) unsigned | Tidak | 0 | - | 5 |
| `omzet` | bigint(20) unsigned | Tidak | 0 | - | 5 |
| `diperbarui_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## reservasi_stok

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `produk_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jumlah` | int(10) unsigned | Tidak | - | - | 5 |
| `status` | enum('aktif','terpakai','dilepas','kedaluwarsa') | Tidak | 'aktif' | MUL | aktif |
| `berakhir_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## retur_item

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `retur_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pesanan_item_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `jumlah` | int(10) unsigned | Tidak | - | - | 5 |
| `nominal` | bigint(20) unsigned | Tidak | - | - | 150000 |

## riwayat_login

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `identitas` | varchar(190) | Tidak | - | - | contoh |
| `ip_address` | varchar(45) | Ya | NULL | - | 127.0.0.1 |
| `user_agent` | varchar(255) | Ya | NULL | - | contoh |
| `berhasil` | tinyint(1) | Tidak | 0 | - | 1 |
| `terjadi_pada` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## riwayat_periode

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `tahun` | smallint(6) | Tidak | - | MUL | 5 |
| `bulan` | tinyint(4) | Tidak | - | - | 5 |
| `aksi` | enum('kunci','buka') | Tidak | - | - | kunci |
| `alasan` | varchar(255) | Ya | NULL | - | contoh |
| `pelaku_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## riwayat_status_akun

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `diubah_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `status_lama` | tinyint(1) | Tidak | - | - | 1 |
| `status_baru` | tinyint(1) | Tidak | - | - | 1 |
| `alasan` | text | Tidak | - | - | Contoh teks keterangan |
| `terjadi_pada` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## riwayat_status_pesanan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `dari_status` | varchar(40) | Ya | NULL | - | menunggu_pembayaran |
| `ke_status` | varchar(40) | Tidak | - | - | menunggu_pembayaran |
| `diubah_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `alasan` | text | Ya | NULL | - | Contoh teks keterangan |
| `terjadi_pada` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## sesi_akun

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `session_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `perangkat` | varchar(255) | Ya | NULL | - | contoh |
| `ip_address` | varchar(45) | Ya | NULL | - | 127.0.0.1 |
| `terakhir_aktif` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `kedaluwarsa_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `perangkat_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |

## status_periode

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `tahun` | smallint(6) | Tidak | - | MUL | 5 |
| `bulan` | tinyint(4) | Tidak | - | - | 5 |
| `dikunci` | tinyint(1) | Tidak | 0 | - | 1 |
| `dikunci_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `dikunci_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## tautan_masuk

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `token_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `kedaluwarsa_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `digunakan_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## terjemahan

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kunci` | varchar(150) | Tidak | - | MUL | contoh |
| `locale` | varchar(10) | Tidak | - | - | contoh |
| `teks` | text | Tidak | - | - | Contoh teks keterangan |

## tinjauan_hak_akses

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `reviewer_id` | bigint(20) unsigned | Ya | NULL | MUL | 1 |
| `hasil` | enum('sesuai','perlu_perubahan','pertahankan','cabut') | Tidak | - | - | sesuai |
| `catatan` | text | Ya | NULL | - | Contoh teks keterangan |
| `ditinjau_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `tinjau_berikutnya` | datetime | Tidak | - | MUL | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## token_pemulihan_sandi

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `token_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `kedaluwarsa_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `digunakan_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## token_verifikasi_surel

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `token_hash` | char(64) | Tidak | - | UNI | a3f5c9e1b27d... |
| `kedaluwarsa_pada` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |
| `diverifikasi_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## versi_berkas_pengguna

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `berkas_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `versi` | int(10) unsigned | Tidak | - | - | 5 |
| `path_acak` | varchar(255) | Tidak | - | - | contoh |
| `sha256` | char(64) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `dibuat_oleh` | bigint(20) unsigned | Ya | NULL | MUL | 5 |
| `created_at` | datetime | Tidak | - | - | 2026-11-15 10:00:00 |

## video_unboxing

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `pesanan_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `pengguna_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `berkas` | varchar(255) | Tidak | - | - | contoh |
| `mime` | varchar(100) | Tidak | - | - | contoh |
| `ukuran` | bigint(20) unsigned | Tidak | - | - | 5 |
| `hapus_setelah` | datetime | Tidak | - | MUL | 2026-11-15 10:00:00 |
| `created_at` | datetime | Tidak | current_timestamp() | - | 2026-11-15 10:00:00 |

## voucher

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `kode` | varchar(60) | Tidak | - | UNI | produk.view |
| `judul` | varchar(150) | Tidak | - | - | contoh |
| `deskripsi` | text | Ya | NULL | - | Contoh teks keterangan |
| `jenis` | enum('persen','nominal') | Tidak | - | - | persen |
| `nilai` | bigint(20) unsigned | Tidak | - | - | 5 |
| `maks_diskon` | bigint(20) unsigned | Ya | NULL | - | 150000 |
| `minimal_belanja` | bigint(20) unsigned | Tidak | 0 | - | 5 |
| `kuota_total` | int(10) unsigned | Ya | NULL | - | 150000 |
| `kuota_terpakai` | int(10) unsigned | Tidak | 0 | - | 5 |
| `batas_per_pengguna` | int(10) unsigned | Tidak | 1 | - | 5 |
| `mulai_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `berakhir_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `updated_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## webhook

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `url` | text | Tidak | - | - | Contoh teks keterangan |
| `secret_hash` | char(64) | Tidak | - | - | a3f5c9e1b27d... |
| `peristiwa` | longtext | Tidak | - | - | Contoh teks keterangan |
| `aktif` | tinyint(1) | Tidak | 1 | - | 1 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |

## webhook_delivery

| Kolom | Tipe | Boleh kosong | Bawaan | Kunci | Contoh isi |
|---|---|---|---|---|---|
| `id` | bigint(20) unsigned | Tidak | - | PRI | 1 |
| `webhook_id` | bigint(20) unsigned | Tidak | - | MUL | 1 |
| `payload` | longtext | Tidak | - | - | {"kunci":"nilai"} |
| `status_code` | smallint(6) | Ya | NULL | - | 5 |
| `percobaan` | smallint(6) | Tidak | 0 | - | 5 |
| `berikutnya` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `terkirim_pada` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
| `created_at` | datetime | Ya | NULL | - | 2026-11-15 10:00:00 |
