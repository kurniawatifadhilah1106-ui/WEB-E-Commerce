# Security review checklist

Jalankan `powershell -ExecutionPolicy Bypass -File .\scripts\security-audit.ps1` pada Windows dengan Composer, npm, dan Git terpasang. Script menjalankan `composer audit --locked`, `npm audit --omit=dev` jika lockfile tersedia, memeriksa `.env`/Git, middleware keamanan, dan registrasi route Laravel.

Checklist review manual:

- Pastikan `.env` tidak masuk Git; gunakan secret manager/environment variables pada server.
- `APP_DEBUG=false`, `APP_ENV=production`, HTTPS aktif, secure/HTTP-only cookies, dan APP_KEY unik.
- Jalankan `database/sql/create_app_roles.sql`; gunakan akun `app_public`, `app_member`, `app_admin`, `app_laporan`, dan `app_audit_writer` sesuai koneksi.
- Periksa rate limiting login, API, upload, dan webhook; uji CSRF, XSS, SQL injection, IDOR, file traversal, session fixation, dan privilege escalation.
- Verifikasi bukti pembayaran/lampiran berada di private storage dan hanya dapat dibaca melalui controller otorisasi.
- Periksa log agar tidak menyimpan password, token, nomor WhatsApp, alamat, atau prompt berisi PII mentah.
- Uji dua admin berbeda untuk persetujuan sensitif dan refund di atas ambang.
- Simpan hasil scan, versi dependensi, tanggal, dan tindakan perbaikan. Script ini adalah pemeriksaan awal, bukan penetration test atau bukti bebas kerentanan.
