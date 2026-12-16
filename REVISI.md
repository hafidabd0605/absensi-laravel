# Revisi struktur — 13 Desember 2026

## Perubahan

- Controller domain memakai nama Indonesia: Laporan, Presensi, Perizinan, Pengaturan, Cadangan, Autentikasi dan Beranda.
- ResourceController dan config/resources.php dihapus; siswa, guru, kelas, jurusan, hari libur dan petugas memiliki controller serta Service sendiri.
- Import/template CSV memakai fungsi spesifik untuk masing-masing data.
- Query, transaksi, rekap, QR, bukti izin, backup dan notifikasi berada di Service.
- Model Pengguna hanya memuat konfigurasi model. Route ditulis eksplisit tanpa logic/dispatch generik.
- View khusus memakai nama Indonesia; layout ada di resources/views/tata-letak.

## Instalasi baru

Ikuti README.md.

## Upgrade dari ZIP sebelumnya

1. Backup database, folder storage, dan .env.
2. Hentikan input aplikasi selama pergantian. Jika notifikasi aktif, habiskan antrean dengan worker kode lama: `php artisan queue:work --stop-when-empty`, lalu hentikan worker. Job lama memakai class SendWhatsapp; pastikan tidak tersisa job lama ketika kode diganti. Failed jobs lama perlu diperiksa/dikirim ulang secara terkontrol, bukan langsung queue:retry dengan class yang sudah diganti.
3. Ekstrak ke direktori aplikasi baru agar file controller/service lama tidak tertinggal karena menimpa folder secara parsial.
4. Pindahkan .env dan data storage instalasi Anda. Untuk SQLite gunakan database yang sama atau salin saat aplikasi berhenti.
5. Jalankan `composer install --no-dev --optimize-autoloader`, `php artisan optimize:clear`, dan `php artisan storage:link` bila diperlukan.
6. Periksa login, siswa, presensi dan laporan; alihkan web server ke public aplikasi baru, lalu jalankan `php artisan optimize`.
7. Hidupkan worker memakai kode baru.

Revisi ini tidak mengubah tabel/kolom atau nama migration. **Tidak perlu migrate:fresh, seed ulang, import ulang, atau membuat APP_KEY baru** untuk upgrade dari ZIP sebelumnya. Pertahankan APP_KEY lama. URL publik/form dan identifier izin tetap sama.

Hasil pengujian ulang tersedia di VERIFIKASI.md.
