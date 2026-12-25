# Bukti uji penyisipan SQL pada proses masuk

Dijalankan 2026-11-22 06:38 terhadap `http://127.0.0.1:8099/masuk` oleh `tests/acceptance/acceptance_50.py`.

| Masukan (identitas dan kata sandi) | HTTP | Hasil |
|---|---|---|
| `' OR '1'='1` | 200 | gagal menembus |
| `admin'--` | 200 | gagal menembus |
| `' OR 1=1 #` | 200 | gagal menembus |
| `" OR ""="` | 200 | gagal menembus |
| `'; DROP TABLE pengguna;--` | 200 | gagal menembus |
| `') OR ('1'='1` | 200 | gagal menembus |
| `' UNION SELECT 1,2,3,4,5 -- -` | 200 | gagal menembus |
| `1' AND SLEEP(3)-- -` | 200 | gagal menembus |

Jumlah baris tabel `pengguna` sebelum dan sesudah: 11 / 11 (tabel tidak terhapus).
