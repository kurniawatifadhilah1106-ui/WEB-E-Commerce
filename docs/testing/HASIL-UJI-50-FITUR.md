# Hasil Uji Penerimaan 50 Fitur (Tahap 1)

Dijalankan 2026-11-22 11:52 oleh `tests/acceptance/acceptance_50.py` terhadap `http://127.0.0.1:8099`.

**Fitur lolos penuh: 3 dari 3.** Kriteria lolos: 5 dari 5.

| Fitur | Kriteria uji | Hasil | Bukti |
|---|---|---|---|
| 23 | Setiap tabel memiliki kunci utama | LOLOS |  |
| 23 | ERD memuat seluruh tabel dan sama dengan skema sebenarnya | LOLOS | [] |
| 24 | Seluruh tabel dan kolom ada di kamus data lengkap dengan tipe, boleh-kosong, dan contoh isi | LOLOS | [] |
| 26 | Seluruh kunci asing punya aturan hapus dan ubah eksplisit beserta alasan tertulis | LOLOS | (107, 107) |
| 26 | Data anak tanpa induk ditolak basis data | LOLOS | annot add or update a child row: a foreign key constraint fails (`toko_ci4`.`pesanan_item`, CONSTRAINT `fk_item_pesanan` FOREIGN KEY ( |
