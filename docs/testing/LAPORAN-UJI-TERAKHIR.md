# Laporan Uji Terakhir (satu perintah)

Dijalankan 2026-12-03 09:09 oleh `scripts/run-all-tests.py` terhadap `http://127.0.0.1:8099` (server uji gagal menyala dalam 40 detik).

**2 lulus dari 10 uji.** Laporan ini ditulis ulang setiap perintah dijalankan; simpan salinannya sebagai bukti.

|Uji|Hasil|Waktu (detik)|Keterangan|
|-|-|-|-|
|skema-statis|LULUS|6.4|Skema: 90 tabel / referensi diperiksa: 848 / temuan: 0|
|statis|**GAGAL**|53.1|PASS 222 file PHP app/tests lolos php -l / PASS 144 target route/controller ditemukan / PASS Katalog 170 fitur/13 kategori; target 90% per kategori = 156 / FAIL Tes helper mandiri gagal: PASS role hierarchy 1 / PASS role hierarchy 2 / PASS role hierarchy 3 / PASS role hierarchy 4 / PASS role hierarchy 5 / PASS password hash and verify / PASS different salt for same password / PASS wrong password r|
|phpunit|LULUS|20.7|Runtime:       PHP 8.4.27 / Configuration: \[JALUR PROYEK LOKAL]\\phpunit.xml.dist / ................SSSSSSSSSSSS                                      28 / 28 (100%) / Time: 00:05.564, Memory: 12.00 MB / OK, but some tests were skipped! / Tests: 28, Assertions: 28, Skipped: 12.|
|rutin-db|**GAGAL**|2.2|LULUS procedure sp\_reservasi\_produk menolak pesanan tidak ada dengan kode PESANAN\_TIDAK\_ADA / LULUS procedure sp\_buka\_periode menolak alasan pendek / LULUS trigger trg\_user\_validate\_insert menolak email salah / GAGAL trigger trg\_audit\_immutable\_update menolak ubah audit / LULUS trigger trg\_kurs\_no\_overlap menolak kurs tumpang tindih / RINGKASAN: 15/16 uji lulus|
|konkurensi|**GAGAL**|0.2|in C:\\Users\\dutaa\\Downloads\\Toko-Online-CI4-GABUNGAN\\Toko-Online-CI4\\tests\\concurrency\\reservation-race.php on line 3 / PHP Fatal error:  Uncaught mysqli\_sql\_exception: Unknown database 'toko\_test' in C:\\Users\\dutaa\\Downloads\\Toko-Online-CI4-GABUNGAN\\Toko-Online-CI4\\tests\\concurrency\\reservation-race.php:9 / Stack trace: / #0 C:\\Users\\dutaa\\Downloads\\Toko-Online-CI4-GABUNGAN\\Toko-Online-CI4\\tests\\|
|penerimaan-tahap1|**GAGAL**|0.0|prasyarat tidak tersedia: server-uji|
|penerimaan-batch2|**GAGAL**|0.0|prasyarat tidak tersedia: server-uji|
|penerimaan-batch3|**GAGAL**|0.0|prasyarat tidak tersedia: server-uji|
|penerimaan-batch4|**GAGAL**|0.0|prasyarat tidak tersedia: server-uji|
|alur-utama|**GAGAL**|0.0|prasyarat tidak tersedia: server-uji|



