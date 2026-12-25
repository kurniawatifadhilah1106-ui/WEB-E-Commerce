# Retensi dan Pengarsipan Log Audit

**Aturan masa simpan:** log audit aktif disimpan 12 bulan (365 hari) di tabel `audit_log` dan tampil di halaman **Audit**. Log yang lebih tua dipindahkan secara logis ke arsip: salinannya, lengkap dengan hash rantai, disimpan di `audit_log_arsip` dan dicari di halaman **Audit → Arsip** (`/admin/audit/arsip`). Baris sumber di `audit_log` tidak dihapus karena tabel itu tidak dapat diubah (trigger dan hak akses) dan rantai hash harus tetap utuh.

**Menjalankan:** `php spark toko:arsip-audit` (jadwalkan bulanan lewat cron atau Task Scheduler). Perintah aman dijalankan berulang (`INSERT IGNORE` pada `audit_id` unik).

**Penelusuran:** halaman arsip dapat disaring menurut aksi, pengguna, dan rentang tanggal; setiap baris memuat ID audit asal, waktu kejadian, dan waktu diarsipkan.

**Keutuhan:** halaman **Audit → Verifikasi keutuhan** dan `php spark toko:verifikasi-audit` memeriksa rantai hash dan menunjuk nomor baris yang berubah atau hilang.
