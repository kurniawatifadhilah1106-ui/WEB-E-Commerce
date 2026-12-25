# Matriks Hak Akses (hasil uji positif dan negatif)

Dihasilkan 2026-11-22 06:38 oleh `tests/acceptance/acceptance_50.py`. Sel **boleh** harus HTTP 200; sel **tolak** harus ditolak (302/303/401/403).

| Halaman | Tamu | Member | Admin | Admin Utama |
|---|---|---|---|---|
| `/` | boleh → 200 ✔ | boleh → 200 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/katalog` | boleh → 200 ✔ | boleh → 200 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/akun` | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/produk` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/pesanan` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/audit` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/laporan/ringkasan` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/master` | tolak → 302 ✔ | tolak → 302 ✔ | boleh → 200 ✔ | boleh → 200 ✔ |
| `/admin/akses` | tolak → 302 ✔ | tolak → 302 ✔ | tolak → 403 ✔ | boleh → 200 ✔ |
