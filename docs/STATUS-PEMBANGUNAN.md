# Status pembangunan Toko Online CI4

Diperbarui 2 Desember 2026.

## Target kontrak

Katalog resmi berisi 170 fitur pada 13 kategori. Syarat kontrak: minimal 85% per kategori. Target proyek: **90% per kategori, yaitu 156 fitur**.

Ada dua hitungan yang sengaja dipisah:

- **Ada implementasi kode:** fitur sudah dibangun dan menurut penelusuran statis tercakup oleh kode dan skrip uji.
- **Terbukti lulus uji:** seluruh kriteria penerimaan sudah dijalankan di MySQL dan lolos. Hanya tahap 1 dan batch 2 (100 fitur) yang sudah pernah dijalankan.

| Kategori | Ada kode | Jumlah | Persen | Target 90% | Terbukti lulus uji |
|---|---:|---:|---:|---:|---:|
| Login dan Autentikasi | 18 | 20 | 90.0% | 18 ✓ | 17 |
| Pengguna, Peran, dan Hak Akses | 12 | 13 | 92.3% | 12 ✓ | 12 |
| Data Induk dan Skema | 15 | 15 | 100.0% | 14 ✓ | 15 |
| Transaksi dan Proses Bisnis | 17 | 17 | 100.0% | 16 ✓ | 15 |
| Laporan dan Analitik | 14 | 14 | 100.0% | 13 ✓ | 8 |
| Audit, Log, dan Kepatuhan | 12 | 12 | 100.0% | 11 ✓ | 11 |
| Logika di Dalam Basis Data | 12 | 12 | 100.0% | 11 ✓ | 11 |
| Kinerja, Pemulihan, dan Mutu | 13 | 14 | 92.9% | 13 ✓ | 0 |
| Integrasi Kecerdasan Buatan | 10 | 11 | 90.9% | 10 ✓ | 0 |
| Integrasi Layanan dan API | 11 | 11 | 100.0% | 10 ✓ | 0 |
| Keamanan Aplikasi dan Data | 11 | 11 | 100.0% | 10 ✓ | 10 |
| Pengalaman Pengguna dan Fitur Pendukung | 10 | 10 | 100.0% | 9 ✓ | 0 |
| Operasional dan Mutu Perangkat Lunak | 10 | 10 | 100.0% | 9 ✓ | 1 |
| **Total** | **165** | **170** | **97.1%** | 156 | **100** |

Semua kategori melewati 90% pada hitungan "ada kode", dan tidak ada fitur terpilih yang melanggar prasyarat (diperiksa dengan `rules.js` kontrak).

## Belum dibangun (5 fitur)

Tidak ada fitur lain yang bergantung pada kelimanya, jadi aman tidak dicentang.

- 84 Masuk dengan Facebook dan X (Login dan Autentikasi)
- 86 Penggabungan akun saat surel sudah terdaftar (Login dan Autentikasi)
- 90 Pemisahan data antarorganisasi (multi organisasi) (Pengguna, Peran, dan Hak Akses)
- 116 Salinan baca (replikasi) pada dua instans basis data (Kinerja, Pemulihan, dan Mutu)
- 120 Pertanyaan bahasa sehari-hari diubah menjadi kueri aman (Integrasi Kecerdasan Buatan)

## Pekerjaan penyempurnaan 2 Desember 2026

- **164 dan 165:** `tests/e2e/alur_utama.py` (alur daftar sampai keluar, gagal menunjuk nomor langkah) dan `scripts/run-all-tests.py` (satu perintah, kode keluar sesuai hasil, laporan di `docs/testing/LAPORAN-UJI-TERAKHIR.md`, kait `.githooks/pre-push`).
- **113:** migrasi `2026-12-01-000026_CompleteAnonymization` dan `PersonalDataEraser`. Lihat `docs/security/ANONIMISASI.md`. Uji: `tests/acceptance/acceptance_batch4.py`.
- **Rebrand:** seluruh nama brand diganti nama umum (Toko Online); awalan nomor pesanan menjadi `ORD-`.

## Catatan kejujuran

Semua pekerjaan 2 Desember dibuat tanpa PHP dan MySQL di lingkungan penyusun, jadi **belum pernah dijalankan**. Fitur 113, 138, 159, 164, 165 dan seluruh batch 3 berstatus "diimplementasikan, belum lulus integrasi" sampai `python scripts/run-all-tests.py` dijalankan dan lulus di mesin dengan MySQL. Pakai basis data baru (`toko_ci4`) agar migrasi 026 membersihkan trigger audit sejak awal.
