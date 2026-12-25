# Rencana uji penerimaan 170 fitur

Setiap fitur memiliki dua kriteria uji pada `docs/katalog-170-fitur.json`. Status `diimplementasikan` tidak dihitung sebagai terpenuhi sampai seluruh kriteria fitur terkait lulus.

## Gerbang wajib
1. `php scripts/verify-static.php` — sintaks PHP app/tests, target route/controller, jumlah katalog, tes helper.
2. `composer test` — PHPUnit CI4.
3. `php spark migrate` pada database uji kosong — semua migration harus selesai tanpa error.
4. `TOKO_RUN_DB_TESTS=1 composer test` — tes SQL MySQL, stored procedure, trigger, view, dan kuota.
5. `php tests/concurrency/reservation-race.php` — dua koneksi memperebutkan stok terakhir; harus tepat satu berhasil.
6. `powershell -ExecutionPolicy Bypass -File scripts/test-load.ps1 -Url http://localhost:8080/` — ukur respons halaman utama.
7. Uji HTTP/browser untuk alur pendaftaran, login, checkout, pembayaran, pengiriman, retur, laporan, dan hak akses.
8. Uji SMTP, OAuth Google, antrean, webhook, backup/restore, konkurensi, dan beban secara terpisah.

## Aturan status
- **Lulus:** semua kriteria penerimaan diuji dan hasilnya tersimpan.
- **Parsial:** implementasi ada, tetapi salah satu kriteria atau integrasi belum lulus.
- **Belum:** implementasi atau bukti belum ada.

Jangan menyamakan lint, keberadaan tabel, atau tes helper dengan lulusnya fitur bisnis.
