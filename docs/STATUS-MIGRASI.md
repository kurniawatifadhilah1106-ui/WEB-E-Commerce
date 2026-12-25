# Status awal migrasi Toko Online ke CodeIgniter 4

Tanggal: 15 November 2026

## Sumber yang diperiksa
- ZIP source Laravel `0.4.7-rebuild`, berisi 317 entri, 48 migration Laravel, 10 controller, 5 model, 39 view, dan 34 feature-test file.
- ZIP kontrak PBD, katalog 170 fitur dalam 13 kategori.

## Ambang pengerjaan
Kontrak bawaan menjelaskan minimal 85% per tab. Target pemilik proyek untuk pengerjaan ulang adalah minimal 90% pada setiap kategori dan minimal 156/170 fitur.

| Kategori | Jumlah fitur | Minimal 90% |
|---|---:|---:|
| Login dan Autentikasi | 20 | 18 |
| Pengguna, Peran, dan Hak Akses | 13 | 12 |
| Data Induk dan Skema | 15 | 14 |
| Transaksi dan Proses Bisnis | 17 | 16 |
| Laporan dan Analitik | 14 | 13 |
| Audit, Log, dan Kepatuhan | 12 | 11 |
| Logika di Dalam Basis Data | 12 | 11 |
| Kinerja, Pemulihan, dan Mutu | 14 | 13 |
| Integrasi Kecerdasan Buatan | 11 | 10 |
| Integrasi Layanan dan API | 11 | 10 |
| Keamanan Aplikasi dan Data | 11 | 10 |
| Pengalaman Pengguna dan Fitur Pendukung | 10 | 9 |
| Operasional dan Mutu Perangkat Lunak | 10 | 9 |
| **Total** | **170** | **156** |

## Status awal
Belum ada fitur kontrak yang dinyatakan lulus pada proyek CI4. Fondasi login yang ada adalah kerangka awal dan belum memiliki skema database maupun test yang dijalankan. Semua fitur harus diberi status berdasarkan bukti implementasi dan test di CI4, bukan sekadar menyalin status Laravel.
