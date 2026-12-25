# Transaksi Bersarang dengan Savepoint

Dihasilkan oleh `tests/acceptance/acceptance_batch2.py` (fitur 112) dari impor produk CSV, yang memakai `App\Libraries\NestedTransaction`.

**Aturan bisnis:** satu berkas impor dibungkus satu transaksi luar; setiap baris memakai savepoint sendiri. Baris yang melanggar aturan (misalnya kategori tidak ada) dibatalkan sendiri dengan `ROLLBACK TO SAVEPOINT`, baris lain tetap disimpan, dan hasilnya dilaporkan per baris.

| Skenario | Baris dikirim | Tabel `produk` | Tabel `mutasi_stok` | Hasil |
|---|---|---|---|---|
| Berhasil (semua valid) | 2 | +2 | +2 | 2 baris tersimpan |
| Gagal sebagian (1 dari 3 baris melanggar kunci asing kategori) | 3 | +2 | +2 | 2 tersimpan, 1 dibatalkan sendiri |

Baris gagal tidak meninggalkan data di `produk` (0 baris) maupun `mutasi_stok` (0 baris).
