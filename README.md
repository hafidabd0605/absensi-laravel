# Absensi Sekolah — Laravel 13 + AdminLTE

Migrasi aplikasi `absensi-sekolah-qr-code` dari CodeIgniter 4 ke Laravel 13. UI menggunakan **jeroennoten/laravel-adminlte 4.1.0** (AdminLTE 4, Bootstrap 5), bukan HTML tiruan. PHP minimum **8.3**. Versi dependency dikunci dalam `composer.lock` dengan `config.platform.php = 8.3.0`.

## Struktur revisi

Penamaan domain memakai bahasa Indonesia: `LaporanController`, `PresensiController`, `PerizinanController`, `PengaturanController`, dan seterusnya.

- Controller: validasi input, pemanggilan Service, return view/JSON/redirect/download.
- Service: query, perhitungan, transaksi, aturan bisnis dan pengolahan file. Service tidak menerima Request atau mengembalikan respons HTTP.
- Model `Pengguna`: konfigurasi tabel, atribut dan casting. Aturan akses berada di `AksesService`.
- Route: URL langsung menuju fungsi controller spesifik; tidak memakai resource controller, `{resource}`, loop, closure aplikasi atau dispatch berdasarkan config.
- Validasi form/CSV dibagi melalui trait `Http/Controllers/Validasi/ValidasiData` di lapisan controller.

Lihat [ARSITEKTUR.md](ARSITEKTUR.md) dan [REVISI.md](REVISI.md).

## Persyaratan

- PHP 8.3+ dan Composer 2.
- Ekstensi ctype, curl, dom/xml, fileinfo, filter, hash, mbstring, openssl, PDO, session, tokenizer, zip; pdo_sqlite untuk SQLite atau pdo_mysql untuk MySQL/MariaDB.
- MySQL 8.0+ / MariaDB 10.3+ atau SQLite 3.26+.
- HTTPS untuk kamera di perangkat selain localhost.
- Aset AdminLTE, Bootstrap, font, icon, OverlayScrollbars dan ZXing sudah ada di `public/`; Node/npm tidak diperlukan untuk menjalankan ZIP ini.

## Instalasi baru (SQLite, paling cepat)

Ekstrak ZIP lalu buka terminal di folder proyek:

```bash
composer install
cp .env.example .env
php artisan key:generate
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
php artisan migrate --seed
php artisan app:create-admin
php artisan storage:link
php artisan serve
```

Di Windows gunakan `copy .env.example .env` sebagai pengganti `cp`. Buka `http://localhost:8000`. Isi username, email opsional, dan password minimal 12 karakter saat menjalankan `app:create-admin`. Tidak ada akun/password default.

Untuk MySQL, buat **database baru**, lalu atur `.env` sebelum `migrate`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=absensi_laravel
DB_USERNAME=absensi
DB_PASSWORD=isi_password_database
```

Timezone default `Asia/Jakarta`; ubah `APP_TIMEZONE` bila sekolah berada di zona lain.

## Memindahkan data dari proyek lama

Lihat [MIGRASI.md](MIGRASI.md). Jangan arahkan Laravel ke database CodeIgniter yang aktif. Gunakan database target baru dan koneksi `legacy` untuk membaca sumber.

## Fitur

- Login/logout dengan session Laravel, CSRF, pembatasan percobaan login, akun aktif/nonaktif.
- Peran superadmin, staf admin, kepala sekolah, scanner, guru/wali kelas.
- Dashboard dan jumlah hadir hari ini menurut cakupan pengguna.
- CRUD siswa, guru, kelas, jurusan, petugas, hari libur; impor CSV transaksi; template CSV; hapus siswa terpilih.
- Kamera QR lokal, pemindai QR USB / RFID keyboard, masuk/pulang, pencegahan duplikasi harian, jam keterlambatan dan poin.
- Wali kelas hanya melihat/mengubah presensi siswa kelasnya; guru tidak dapat mengubah presensi dirinya sendiri.
- Kartu QR SVG, download per orang / semua dalam ZIP dan cetak halaman. Kode QR yang diimpor tetap sama.
- Pengajuan izin/sakit siswa dan guru; upload bukti privat; persetujuan dan penolakan; persetujuan tidak menimpa presensi yang sudah ada.
- Laporan rekap rentang tanggal, filter jenis/kelas, ekspor CSV seluruh hasil, cetak halaman.
- Cek kehadiran mandiri membutuhkan NIS/NUPTK **dan kode QR**, sehingga identitas saja tidak membuka riwayat.
- Pengaturan sekolah, logo, jam masuk/pulang, hari kerja; generator libur akhir pekan.
- Audit aktivitas; backup/restore database JSON dan foto ZIP dengan pemeriksaan file.
- Notifikasi Fonnte melalui queue; nonaktif secara default.

## Kebijakan presensi

- Hari libur/nonhari kerja tidak menerima scan. Satu presensi per orang per tanggal dijamin unique index.
- Scan pulang memerlukan scan masuk; scan ulang tidak mengganti jam pertama.
- Siswa terlambat mendapat satu poin per hari, bukan satu poin per menit. Koreksi presensi memperbarui poin terkait.
- Alfa tanpa record dihitung ketika tanggal telah berlalu atau batas jam pulang hari ini tercapai. Sebelum itu statusnya “Belum scan”.
- Rekap kelas memakai keanggotaan kelas siswa saat ini, mengikuti keterbatasan data sumber yang tidak menyimpan tanggal mulai/akhir keanggotaan. Perpindahan kelas dapat memengaruhi rekap historis per kelas.
- Izin yang disetujui hanya dicatat untuk hari kerja. Jika ada presensi pada salah satu tanggal, seluruh persetujuan dibatalkan agar petugas dapat menyelesaikan konflik.

## Notifikasi WhatsApp

```dotenv
WA_NOTIFICATION=true
WHATSAPP_TOKEN=token_fonnte_anda
QUEUE_CONNECTION=database
```

Jalankan worker:

```bash
php artisan queue:work --tries=3
```

Pada production gunakan Supervisor/systemd agar worker tetap hidup. Notifikasi dijadwalkan setelah transaksi presensi sukses. Token tidak disimpan di source atau audit log. Koneksi Fonnte dan kamera fisik perlu diuji dengan perangkat/akun sekolah.

## Impor CSV

Unduh template dari halaman masing-masing data. Kolom relasi memakai ID, ditampilkan pada form/daftar. Setiap file diimpor dalam satu transaksi; satu baris invalid membatalkan seluruh file. Untuk petugas, `roles` dipisah titik koma, contoh `admin;guru`; `active` bernilai `1`/`0`; password minimal 12 karakter. Peran guru harus memiliki `id_guru`. Nomor NIS/NUPTK/RFID harus disimpan sebagai teks agar angka nol di depan tidak hilang saat diedit di Excel.

## Backup dan restore

- Backup database berformat JSON aplikasi Laravel ini; dump SQL CodeIgniter **bukan** file restore untuk halaman ini. Gunakan importer untuk sumber lama.
- Backup JSON menyertakan data pribadi dan hash password. Simpan secara privat.
- Foto/bukti dipisah dari database. Unduh kedua jenis backup.
- Restore database memerlukan password akun saat ini dan teks `RESTORE`, mengganti seluruh data secara transaksional, lalu logout. Masuk kembali memakai akun dalam backup.
- Backup harus memiliki superadmin aktif. File foto restore dibatasi JPG/PNG dan path yang diizinkan; ZIP tidak diekstrak langsung ke webroot.

## Deployment Apache / hosting

1. Gunakan PHP 8.3+ pada CLI **dan** web server.
2. `composer install --no-dev --optimize-autoloader`.
3. Atur `.env`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://domain-anda`, `SESSION_SECURE_COOKIE=true`.
4. Buat key sekali, jalankan migration, seed, dan importer / pembuatan admin sesuai kondisi.
5. Arahkan DocumentRoot ke folder `public`, aktifkan `mod_rewrite`, izinkan `.htaccess`.
6. Beri proses web hak tulis pada `storage` dan `bootstrap/cache`; jangan gunakan chmod 777.
7. `php artisan storage:link`, lalu `php artisan optimize`.
8. Jalankan queue worker jika notifikasi diaktifkan.

Jangan jalankan `migrate:fresh` atau menyalin `.env` dari proyek lama pada database produksi. `.env`, database uji, vendor, node_modules, log dan akun uji tidak disertakan dalam ZIP.

## Mengembangkan UI

```bash
npm ci --ignore-scripts
php artisan adminlte:install --only=vendor_assets
```

Menu dan konfigurasi ada di `config/adminlte.php`; layout aplikasi di `resources/views/tata-letak/aplikasi.blade.php` menggunakan `@extends('adminlte::page')`. Jangan memakai `adminlte:install --force` tanpa memeriksa konfigurasi, karena dapat menimpa menu.

## Pengujian

```bash
composer install
php artisan test
vendor/bin/pint --test app routes config database tests bootstrap/app.php
```

Lihat [VERIFIKASI.md](VERIFIKASI.md) untuk hasil dan batas pengujian. Rute lama dan AJAX CodeIgniter diganti rute Laravel; tidak disediakan API kompatibilitas biner bagi integrasi eksternal yang memakai endpoint lama.

## Atribusi

Kode asal mengikuti LICENSE sumber yang disertakan. Laravel, Laravel-AdminLTE, AdminLTE dan dependency lain mengikuti lisensi masing-masing. Lihat [THIRD_PARTY.md](THIRD_PARTY.md).
