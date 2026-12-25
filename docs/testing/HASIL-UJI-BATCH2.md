# Hasil Uji Penerimaan Batch 2

Dijalankan 2026-11-22 06:39 oleh `tests/acceptance/acceptance\_batch2.py` terhadap `http://127.0.0.1:8099`.

**Fitur lolos penuh: 50 dari 50.** Kriteria lolos: 150 dari 150.

|Fitur|Kriteria uji|Hasil|Bukti|
|-|-|-|-|
|89|Akun belum terverifikasi tidak dapat masuk|LOLOS||
|89|Kirim ulang dibatasi frekuensinya (tiga permintaan beruntun tidak menggandakan tautan)|LOLOS|1|
|89|Tautan kedaluwarsa ditolak lalu dapat dikirim ulang dan tautan baru berfungsi|LOLOS|(True, True)|
|89|Setelah verifikasi akun dapat masuk|LOLOS||
|07|Token tersimpan sebagai hash, bukan teks asli|LOLOS|\[HASH DISEMBUNYIKAN]|
|07|Token berfungsi sekali: sandi baru berlaku, pemakaian kedua ditolak|LOLOS||
|07|Token kedaluwarsa ditolak|LOLOS||
|87|Tautan sekali pakai: pemakaian pertama masuk, pemakaian kedua ditolak|LOLOS|(True, False)|
|87|Tautan kedaluwarsa ditolak|LOLOS||
|87|Token tersimpan sebagai hash, bukan teks asli|LOLOS||
|10|Verifikasi dua langkah dapat diaktifkan dengan kode dari aplikasi autentikator|LOLOS|\[KODE 2FA DISEMBUNYIKAN]|
|10|Masuk tanpa kode yang benar ditolak walaupun kata sandi benar|LOLOS||
|10|Kode salah ditolak|LOLOS||
|10|Kode yang benar berhasil|LOLOS||
|10|Kode yang sudah dipakai tidak dapat dipakai ulang dan kode kedaluwarsa ditolak|LOLOS|(False, False, False)|
|88|Perangkat baru memicu pemberitahuan kepada pengguna|LOLOS||
|88|Sesi terhubung ke perangkat tepercaya yang dipakai untuk masuk|LOLOS|(True, '1')|
|88|Sesi perangkat yang dicabut berakhir sedangkan perangkat lain tetap aktif|LOLOS|(False, True)|
|82|Satu pengguna dapat memiliki beberapa penyedia sekaligus|LOLOS|('', '')|
|82|Identitas eksternal yang sama tidak bisa ditautkan ke dua akun berbeda|LOLOS|d',now()) --------------  ERROR 1062 (23000) at line 1: Duplicate entry 'google-g-329533' for key 'uq\_provider\_identity'|
|85|Pelepasan akun sosial terakhir tanpa kata sandi ditolak dengan penjelasan|LOLOS|Keamanan Akun Toko Online Katalog Akun Keamanan Keluar Akun Google ini adalah satu-satunya cara masuk Anda dan Anda belum memiliki kata sand|
|85|Penautan dan pelepasan tercatat pada riwayat (audit)|LOLOS||
|108|Ganti kata sandi menghasilkan tepat satu pemberitahuan|LOLOS||
|108|Pengaktifan 2FA menghasilkan tepat satu pemberitahuan|LOLOS||
|108|Pemberitahuan tidak memuat kata sandi, kode, atau token|LOLOS|\[]|
|108|Penguncian akun menghasilkan pemberitahuan|LOLOS||
|143|Isi tabel tidak terbaca tanpa kunci aplikasi|LOLOS|\[CIPHERTEXT DISEMBUNYIKAN]|
|143|Pemilik akun dapat membaca kembali datanya lewat aplikasi|LOLOS||
|143|Kunci tidak disimpan di basis data yang sama (dan nilai asli tidak ada di dump)|LOLOS|64|
|144|Berkas berbahaya yang menyamar sebagai gambar (isi PHP, ekstensi ganda, terlalu besar) ditolak|LOLOS|(0, 0)|
|144|Berkas sah diterima, tetapi tidak dapat dijalankan atau diunduh lewat alamat langsung (di luar folder publik)|LOLOS|(\[404, 404, 404, 404], '7081f0ef42fc3f0a1d52')|
|148|Persetujuan tercatat dengan versi kebijakan dan waktunya|LOLOS|kebijakan\_privasi	2026.11	1|
|148|Pendaftaran tanpa persetujuan ditolak|LOLOS||
|148|Permintaan hapus memiliki status dan batas waktu (30 hari) dan dijalankan|LOLOS|selesai	1	1	30|
|149|Pengguna tanpa hak melihat data tersamarkan di layar dan di berkas ekspor|LOLOS||
|149|Pengguna berhak melihat data penuh (layar dan ekspor) dan pembukaannya tercatat di log|LOLOS|5|
|150|Data lama dapat dibaca dengan kunci baru setelah rotasi (dan tidak dengan kunci lama)|LOLOS|ak, ya]: Ciphertext berhasil dirotasi: 2. Simpan kunci baru dengan aman dan jangan hapus kunci lama sebelum verifikasi.|
|150|Prosedur rotasi dapat diulang (dibalik ke kunci awal) dan terdokumentasi|LOLOS||
|18|Pengaturan atasan menolak atasan diri sendiri dan rantai melingkar|LOLOS||
|18|Atasan melihat pesanan bawahannya saja (bukan milik orang lain)|LOLOS||
|18|Bawahan dan orang lain tidak dapat melihat data satu sama lain lewat tim|LOLOS||
|18|Pesanan orang lain tetap tidak dapat dibuka langsung oleh atasan (404)|LOLOS||
|21|Tanpa izin, akses ke halaman produk admin ditolak|LOLOS||
|21|Izin sementara berlaku dalam rentangnya lalu otomatis tidak berlaku setelah berakhir|LOLOS|(True, True)|
|21|Rentang lebih dari 30 hari ditolak|LOLOS||
|21|Pencabutan dini langsung efektif|LOLOS||
|21|Pemberian dan pencabutan tercatat|LOLOS|temporary\_permission\_granted,temporary\_permission\_granted,temporary\_permission\_revoked|
|22|Permintaan dicatat berstatus menunggu dan perubahan belum berlaku|LOLOS||
|22|Pemohon tidak dapat menyetujui permintaannya sendiri (panggilan langsung ditolak)|LOLOS||
|22|Setelah disetujui pihak lain perubahan berlaku, pemohon dan penyetuju tercatat|LOLOS|19	1	disetujui	Disetujui untuk uji|
|91|Halaman tinjauan menampilkan pengguna, peran, dan waktu terakhir masuk|LOLOS||
|91|Keputusan pertahankan dan cabut tercatat; setelah dicabut akses admin hilang|LOLOS|pertahankan,cabut|
|91|Pencabutan lewat tinjauan masuk log audit|LOLOS||
|92|Percobaan menyetujui dokumen sendiri ditolak oleh aplikasi|LOLOS||
|92|Batasan yang sama dijaga basis data (ubah langsung ditolak)|LOLOS|id=2 --------------  ERROR 1644 (45000) at line 1: Pemisahan tugas: pemohon tidak boleh menyetujui permintaannya sendiri|
|92|Admin tidak dapat memverifikasi pembayaran pesanannya sendiri|LOLOS||
|92|Basis data menolak keputusan oleh pembuat dokumen walau lewat panggilan langsung|LOLOS|--------------  ERROR 1644 (45000) at line 1: Pemisahan tugas: pembuat dokumen tidak boleh memutuskan dokumennya sendiri|
|38|Retur bernilai besar (Rp600.000) butuh dua persetujuan: satu persetujuan belum cukup|LOLOS||
|38|Orang yang sama tidak bisa memberi dua persetujuan|LOLOS|1|
|38|Setelah persetujuan kedua oleh orang berbeda retur disetujui dan refund tercatat|LOLOS||
|38|Retur bernilai kecil (Rp90.000) cukup satu persetujuan|LOLOS||
|62|Setiap keputusan memiliki pelaku, waktu, dan alasan|LOLOS|\['1\\t1\\t1', '19\\t1\\t1']|
|62|Keputusan pembayaran dan perubahan hak juga tercatat di tabel keputusan|LOLOS||
|62|Keputusan tidak dapat diubah atau dihapus (bahkan oleh akun root) dan alasan pendek ditolak|LOLOS|('1644 (45000) at line 1: Keputusan dokumen tidak dapat diubah', 'ONSTRAINT `chk\_keputusan\_alasan` failed for `toko\_ci4`.`keputusan\_do|
|99|Jumlah retur melebihi yang dibeli ditolak; retur sebagian (1 dari 2) diterima|LOLOS||
|99|Nominal refund tidak boleh melebihi nilai barang yang diretur|LOLOS||
|99|Stok dan refund setelah retur sama dengan hitungan manual (stok +1, refund Rp150.000)|LOLOS|(7, 8)|
|99|Retur kedua melebihi sisa yang boleh diretur tetap ditolak|LOLOS||
|45|Laporan memuat minimal tiga tabel dari beberapa tabel basis data (pesanan, item, kategori, pengguna)|LOLOS|6|
|45|Rentang tanggal sehari menghasilkan angka yang cocok dengan hitungan manual|LOLOS|(\[\['Jumlah pesanan', '1'], \['Omzet', 'Rp750.000']], '1', '750000')|
|45|Mengubah rentang ke tanggal tanpa data mengosongkan isi laporan|LOLOS|\[\['Jumlah pesanan', '0']]|
|46|Rekap per kelompok menampilkan jumlah pesanan, jumlah terjual, dan omzet yang cocok dengan hitungan manual|LOLOS|\[\['Serum 329533', '2', '12', 'Rp1.350.000']]|
|46|Peringkat urut benar (jumlah terbesar dulu, seri berbagi peringkat yang sama)|LOLOS|\[\['1', 'Krim Malam 329533', '5', 'Rp600.000'], \['1', 'Toner Mawar 329533', '5', 'Rp450.000'], \['3', 'Serum Vitamin C 329533', '2', 'Rp300.00|
|46|Urutan menurut omzet dan menurut nama juga benar|LOLOS|(\[\['1', 'Krim Malam 329533', '5', 'Rp600.000'], \['2', 'Toner Mawar 329533', '5', 'Rp450.000'], \['3', 'Serum Vitamin C 329533', '2', 'Rp300.0|
|47|Dashboard memakai minimal dua view basis data|LOLOS|\['vw\_dashboard\_pesanan', 'vw\_dashboard\_stok\_menipis']|
|47|Angka dashboard berubah ketika data berubah (pesanan menunggu +1, stok menipis ikut berubah)|LOLOS|(10, 11)|
|48|Laporan memuat nilai tiap periode, selisih, dan persentase yang benar (150.000 menjadi 450.000: +200%)|LOLOS|\[\['Periode ini', '2031-02-18 s.d. 2031-02-19', '1', 'Rp450.000'], \['Periode sebelumnya', '2031-02-16 s.d. 2031-02-17', '1', 'Rp150.000'], \['|
|48|Periode tanpa data ditangani tanpa kesalahan atau pembagian nol|LOLOS|(200, \[\['Perubahan (%)', '-', 'Tidak tersedia (periode sebelumnya kosong)', 'Tidak tersedia (periode sebelumnya kosong)']])|
|49|Tabel silang cocok dengan rekap per kategori dan per periode|LOLOS|(\['Kategori', '2020-06', '2020-07', 'Total'], \['Serum 329533', 'Rp150.000', 'Rp390.000', 'Rp540.000'], \['Serum 329533', '2', '4', 'Rp540.000|
|49|Penambahan periode baru menambah kolom pada tabel silang tanpa mengubah struktur tabel basis data|LOLOS|\['Kategori', '2020-06', '2020-07', '2020-08', 'Total']|
|51|Masukan urutan, arah, atau status berbahaya ditolak dan tidak pernah dieksekusi|LOLOS|\[]|
|51|Semua kombinasi urutan dan arah yang sah menghasilkan urutan benar|LOLOS|\[]|
|52|Berkas CSV berkode UTF-8 dengan BOM, dapat dibuka di lembar kerja, kolom konsisten di setiap baris|LOLOS|(\['Jenis', 'Nama', 'Jumlah', 'Omzet'], {4}, 5)|
|52|Isi berkas cocok dengan layar (jumlah baris produk dan kategori sama)|LOLOS||
|52|Hasil cetak memuat semua kolom dan diatur agar tidak terpotong (A4 lanskap, kata membungkus)|LOLOS||
|53|Dua peran melihat isi laporan berbeda: admin tidak melihat nilai uang, Admin Utama melihat|LOLOS||
|53|Angka total sesuai data yang boleh dilihat tiap peran (jumlah untuk admin, omzet untuk Admin Utama)|LOLOS|(\[\['Serum 329533', '2', '12']], \[\['Serum 329533', '2', '12', 'Rp1.350.000']])|
|53|Ekspor mengikuti hak yang sama (tanpa kolom omzet untuk admin)|LOLOS||
|28|Ada kondisi sebelum dan sesudah normalisasi yang terdokumentasi (1NF, 2NF, 3NF) dan tabel yang disebut nyata|LOLOS|\['kategori\_produk', 'mutasi\_stok', 'pengguna', 'pesanan', 'pesanan\_item', 'produk', 'produk\_versi', 'referensi\_kurir', 'referensi\_status\_pes|
|28|Setiap pelanggaran bentuk normal yang disengaja memiliki alasan tertulis dan kolomnya nyata|LOLOS|\['`pesanan.nama`, `pesanan.alamat`, `pesanan.no\_wa` (salinan data pembeli).', '`pesanan\_item.nama\_produk` dan `pesanan\_item.harga\_satuan` (s|
|32|Setelah tiga kali perubahan, ketiga versi lama dapat dilihat (100.000, 110.000, 120.000)|LOLOS|\[120000, 110000, 100000]|
|32|Versi lama dapat dipulihkan menjadi data aktif (harga kembali 100.000) dan pemulihan tercatat sebagai versi baru|LOLOS||
|33|Berkas berisi baris benar dan salah: baris benar masuk, kesalahan dilaporkan per baris dengan nomor barisnya|LOLOS|Impor selesai: 2 produk baru, 0 diperbarui, 0 tidak berubah, 4 baris bermasalah. Baris 4: nama, harga (>0), atau stok (>=0) tidak vali|
|33|Stok awal hasil impor tercatat sebagai mutasi dan nilainya benar|LOLOS||
|33|Impor yang diulang tidak menggandakan data (semua baris benar dilaporkan tidak berubah)|LOLOS|Impor selesai: 0 produk baru, 0 diperbarui, 2 tidak berubah, 4 baris bermasalah. Baris 4: nama, harga (>0), atau stok (>=0) tidak vali|
|33|Impor ulang dengan nilai berbeda memperbarui data yang sama (harga dan stok) tanpa menambah baris|LOLOS||
|112|Skenario berhasil: semua rincian valid masuk (2 produk, 2 mutasi)|LOLOS|({'produk': 11, 'mutasi\_stok': 35}, {'produk': 13, 'mutasi\_stok': 37})|
|112|Skenario gagal sebagian: hanya rincian yang gagal dibatalkan (savepoint), rincian lain tetap tersimpan|LOLOS|({'produk': 13, 'mutasi\_stok': 37}, {'produk': 15, 'mutasi\_stok': 39}, 0, 0)|
|96|Berkas dapat dibuka ulang tanpa karakter rusak (UTF-8, tanda baca, koma, dan kutip bertahan)|LOLOS|\['21', 'Krim Ñandú "Premium", 50ml 329533', '', 'krim-ñandú-premium-50ml-329533', '55000', '', '3', '25', 'Deskripsi, dengan koma dan tanda|
|96|Jumlah baris berkas sama dengan jumlah data pada layar dan di basis data|LOLOS|(16, '16')|
|95|Setelah penggabungan tidak ada rujukan transaksi (item pesanan, keranjang, reservasi, foto) yang menunjuk data lama|LOLOS|({'pesanan\_item': 1, 'keranjang\_item': 1, 'reservasi\_stok': 1}, {'pesanan\_item': 0, 'keranjang\_item': 0, 'reservasi\_stok': 0, 'produk\_foto':|
|95|Data yang digabung tersimpan di arsip (baris produk dan catatan penggabungan) dan stok tetap konsisten dengan mutasi|LOLOS|('22\\t23\\t1\\t1', 7, 7, 0)|
|94|Satu kueri menampilkan seluruh turunan sebuah simpul sampai kedalaman bebas|LOLOS|\[(' Akar 329533', '0'), (' Anak 329533', '1'), (' Cucu 329533', '2'), ('Cicit 329533', '3'), ('abang 329533', '2')]|
|94|Siklus (A menjadi induk B dan B induk A, atau induk diri sendiri) ditolak|LOLOS||
|93|Transaksi lama tetap memakai kurs saat itu walau kurs berubah (6,00 untuk pesanan lama, 7,00 untuk hari ini)|LOLOS|(6, 7)|
|93|Kurs baru menutup kurs sebelumnya sehingga hanya satu kurs aktif per pasangan|LOLOS|(2, 3, 1)|
|93|Kurs yang tumpang tindih pada tanggal yang sama ditolak oleh aplikasi dan oleh basis data|LOLOS|(3, '45000) at line 1: Sudah ada kurs berlaku pada rentang tanggal yang sama untuk pasangan mata uang ini')|
|57|Pengguna melihat pesan ramah dengan kode rujukan, bukan rincian teknis (tanpa nama kelas, jalur berkas, atau jejak)|LOLOS|(500, \[])|
|57|Kesalahan aplikasi tercatat terstruktur dengan lokasi berkas dan baris, alamat, metode, dan kode yang sama|LOLOS|aplikasi	critical	RuntimeException	app/Config/Routes.php	1	/\_\_uji/galat	GET|
|57|Kesalahan basis data tercatat terpisah (kategori basis\_data) dan juga tidak membocorkan SQL ke pengguna|LOLOS|basis\_data	1|
|60|Pola yang disimulasikan (enam kali gagal masuk beruntun) menghasilkan peringatan kepada Admin Utama|LOLOS|('ool - Server Time: 2026-11-22 13:39:06 UTC+07:00\\n\\nNotifikasi keamanan dibuat: 4\\n', 'gagal dalam 15 menit. IP terakhir: 127.0.0.1\\nPengg|
|60|Aktivitas normal (satu kali salah lalu berhasil) tidak memicu penanda|LOLOS||
|60|Menjalankan ulang tidak menggandakan peringatan yang sama|LOLOS||
|61|Log lebih dari 12 bulan masuk arsip, log baru tidak|LOLOS|('1', '0', '+07:00\\n\\nArsip audit diperbarui: 1 baris baru. Sumber audit immutable tetap dipertahankan.\\n')|
|61|Pengarsipan dapat diulang tanpa menggandakan|LOLOS||
|61|Data arsip tetap dapat ditelusuri lewat halaman arsip dan tidak mengotori daftar audit aktif|LOLOS||
|109|Pemeriksaan keutuhan dapat dijalankan dari halaman pengelola dan melaporkan rantai valid|LOLOS|Verifikasi Keutuhan Audit Toko Online Katalog Akun Keamanan Dashboard Produk Data Induk Pesanan Retur Pengguna Laporan Audit Hak Akses Kelua|
|109|Mengubah satu baris lama membuat pemeriksaan gagal dan menunjuk nomor barisnya (halaman dan perintah CLI)|LOLOS|('4', ' Verifikasi Keutuhan Audit Toko Online Katalog Akun Keamanan Dashboard Produk Data Induk Pesanan Retur Pengguna Laporan Audit Hak Akse|
|109|Setelah baris dipulihkan dan trigger dipasang kembali rantai valid lagi dan tabel kembali tidak dapat diubah|LOLOS||
|42|Lampiran berjenis atau berukuran terlarang (exe, ekstensi ganda, 6 MB, isi tidak sesuai) ditolak|LOLOS||
|42|Lampiran PDF yang sah diterima dan terhubung ke dokumennya|LOLOS|46	application/pdf	1|
|42|Lampiran ikut terhapus bersama dokumennya (aturan CASCADE pada semua tabel lampiran)|LOLOS|{'video\_unboxing': 'CASCADE', 'lampiran\_retur': 'CASCADE', 'bukti\_pembayaran': 'CASCADE'}|
|43|Daftar terlambat memuat pesanan lewat tenggat dengan jam keterlambatan sesuai hitungan manual (3, 20, 1 jam) dan tidak memuat yang belum jatuh tempo|LOLOS|\[('000001', '20'), ('000001', '3'), ('000001', '1')]|
|43|Urutan dari yang paling terlambat|LOLOS||
|43|Pengingat terkirim untuk pesanan terlambat (bukan yang belum jatuh tempo) dan tidak berulang pada hari yang sama|LOLOS|(0, 3, 3)|
|69|Prosedur memproses seluruh pesanan terlambat dan hasilnya cocok hitungan manual (1.500, 12.500 dengan batas 5%, 200)|LOLOS|{'o1': '3\\t1500', 'o2': '20\\t12500', 'o3': '1\\t200', 'o4': ''}|
|69|Aman dijalankan ulang tanpa menggandakan denda (nilai sama, jumlah baris sama)|LOLOS||
|69|Biaya keterlambatan tampil di halaman admin|LOLOS||
|68|Event terjadwal (jadwal singkat 2 detik) mengisi rekap harian sesuai hitungan manual (1 pesanan, 3 item, Rp390.000)|LOLOS|1	3	390000|
|68|Event berjalan berulang tanpa menggandakan hasil (waktu pembaruan berubah, isi dan jumlah baris tetap)|LOLOS|('2026-11-22 06:39:13', '2026-11-22 06:39:17', 1)|
|68|Jadwal dikembalikan ke satu hari dan dapat diinspeksi dari information\_schema|LOLOS||
|101|Stok yang ditahan satu pembeli tidak dapat dibeli pembeli lain (stok 0)|LOLOS||
|101|Pembeli kedua gagal membeli selama stok ditahan (tidak ada pesanan)|LOLOS||
|101|Setelah tahanan kedaluwarsa stok kembali otomatis (tanpa campur tangan manusia), pesanan dibatalkan, dan tercatat|LOLOS||
|101|Setelah stok dilepas pembeli lain dapat membelinya|LOLOS||
|102|Voucher dapat dikonfigurasi dari halaman admin (jenis, nilai, kuota, masa berlaku, minimal belanja)|LOLOS||
|102|Voucher persen (10%) dibatasi diskon maksimal: 300.000 - 20.000 = 280.000|LOLOS|300000/20000/280000|
|102|Voucher nominal memotong total: 300.000 - 15.000 = 285.000|LOLOS|300000/15000/285000|
|102|Batas per pengguna: pemakaian kedua oleh akun yang sama ditolak|LOLOS||
|102|Voucher kedaluwarsa, belum berlaku, belum memenuhi minimal belanja, atau tidak ada ditolak|LOLOS|\[]|
|102|Kuota habis: pemakai pertama berhasil (295.000), pemakai berikutnya ditolak, dan kuota terpakai tercatat|LOLOS|('300000/5000/295000', None)|
|97|Hasil cetak memuat nomor, penerima, setiap rincian, dan total yang sama dengan data tersimpan|LOLOS|\[NOMOR PESANAN UJI], \[PENGGUNA UJI]|
|97|Mencetak ulang tidak mengubah nomor maupun isi dokumen (halaman identik, data tidak berubah)|LOLOS||
|97|Pelanggan lain tidak dapat mencetak dokumen ini (404)|LOLOS||
|71|Setiap function, procedure, trigger, dan event memiliki dokumentasi|LOLOS|OK: 15 routine, 40 trigger, 3 event|
|71|Setiap procedure/function dan event memiliki contoh pemakaian (blok kode)|LOLOS|(19, 15)|
|71|Skrip uji dapat dijalankan dan melaporkan lulus atau gagal per uji (semua lulus)|LOLOS|ble\_update menolak ubah audit LULUS trigger trg\_kurs\_no\_overlap menolak kurs tumpang tindih  RINGKASAN: 16/16 uji lulus|
|111|Akun peran tidak dapat membaca tabel dasar secara langsung|LOLOS||
|111|View menampilkan hanya kolom yang diizinkan (tanpa nama, alamat, telepon, pengguna) dan hanya baris pesanan terbuka|LOLOS|\['nomor', 'status', 'tanggal', 'kurir', 'total']|
|111|Peran gudang hanya melihat nama dan stok produk aktif; tidak dapat membaca tabel, view peran lain, atau menulis|LOLOS||



