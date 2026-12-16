# Hasil verifikasi — 13 Desember 2026

## Lulus

- Runtime PHP **8.3.37**: **29 tests, 612 assertions**, seluruhnya lulus.
- Composer dependency resolution menggunakan platform **PHP 8.3.0**; `composer.lock` disertakan.
- `composer validate --strict` dan `composer check-platform-reqs` pada PHP 8.3 lulus.
- Migration + seed SQLite, render halaman admin/teacher/public, cache Blade, cache route, cache config lulus.
- Paket terpasang: Laravel **13.46.0**, jeroennoten/laravel-adminlte **4.1.0**, AdminLTE **4.10.5**.

## Cakupan pengujian otomatis

Login/logout dan akun nonaktif; halaman admin; scanner QR/RFID masuk/pulang; duplikasi dan poin; libur/nonhari kerja; otorisasi scanner/kepsek/guru; pembatasan wali kelas; koreksi presensi; validasi tanggal; validasi CRUD/RFID; rollback CSV; pengajuan izin dan privasi bukti; persetujuan izin dan konflik presensi; alfa/belum scan; QR SVG/ZIP dan ekspor CSV; portal mandiri; backup roundtrip dan rollback relasi; konfirmasi restore; penolakan ZIP traversal; redaksi password dari audit.

Importer diuji dengan fixture skema Shield: dry-run tanpa perubahan, impor aktual, ID/QR/presensi terjaga, login hash lama, penolakan impor ulang, dan rollback seluruh impor bila presensi duplikat.

Tambahan revisi: pemetaan route eksplisit, pemeriksaan batas Controller/Service/Model, impor siswa/guru terpisah, rollback duplikasi CSV, impor petugas, template/form tiap domain, dan rollback hapus siswa terpilih.

## Batas verifikasi

- Database pengujian memakai SQLite. Server MySQL/MariaDB nyata dan database produksi sekolah belum diuji.
- Render HTTP/Blade diuji otomatis; inspeksi visual desktop/mobile melalui browser tidak selesai karena lingkungan browser tidak dapat membuka aplikasi lokal.
- Kamera fisik, pemindai RFID/USB, izin kamera perangkat, queue worker production, dan pengiriman Fonnte nyata belum diuji.
- Dockerfile disertakan sebagai jalur deployment PHP 8.3, tetapi image Docker belum dibangun dalam lingkungan ini.
- Importer memetakan grup resmi. Permission individual/custom, autentikasi custom, dan integrasi yang memanggil endpoint CodeIgniter perlu ditinjau sesuai MIGRASI.md.

Tidak ada data produksi yang dimodifikasi atau situs yang dipublikasikan. Jalankan instalasi pada staging dan cocokkan jumlah data sebelum cutover.
