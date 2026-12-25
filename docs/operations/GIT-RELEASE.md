# Alur Git dan rilis

1. Buat branch fitur dari `main`; satu perubahan terukur per branch.
2. Jalankan `php scripts/verify-static.php`, PHPUnit, migration database uji, dan review silang.
3. Pastikan `.env`, backup, file upload, dan rahasia tidak masuk commit.
4. Merge hanya setelah review dan tes lulus.
5. Buat tag versi semantik, misalnya `v0.5.0`, lalu catat migration, fitur, perbaikan, dan batasan pada changelog.
6. Simpan hasil tes dan checksum artefak rilis.

Riwayat kontribusi Git harus berasal dari commit nyata masing-masing anggota; jangan membuat commit palsu untuk memenuhi bukti.
