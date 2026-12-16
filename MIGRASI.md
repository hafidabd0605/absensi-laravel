# Migrasi CodeIgniter 4 → Laravel 13

## Alur yang disarankan

1. Backup SQL database lama dan folder `public/uploads`; hentikan perubahan data sumber selama final cutover.
2. Siapkan **database Laravel kosong yang terpisah**. Database CodeIgniter tidak dimodifikasi importer.
3. Install dependency, salin `.env.example`, generate key, lalu `php artisan migrate --seed`.
4. **Jangan buat akun admin / data master terlebih dahulu** jika akan memakai importer.
5. Isi koneksi sumber di `.env` (sebaiknya akun MySQL dengan izin SELECT):

```dotenv
LEGACY_DB_HOST=127.0.0.1
LEGACY_DB_PORT=3306
LEGACY_DB_DATABASE=db_absensi_lama
LEGACY_DB_USERNAME=pembaca_legacy
LEGACY_DB_PASSWORD=password_sumber
```

6. Jika config pernah di-cache: `php artisan config:clear`.
7. Jalankan pemeriksaan tanpa menyimpan hasil:

```bash
php artisan app:import-legacy --dry-run --photos="/path/proyek-lama/public/uploads"
```

8. Bila berhasil, jalankan impor aktual:

```bash
php artisan app:import-legacy --photos="/path/proyek-lama/public/uploads"
php artisan storage:link
```

9. Bandingkan jumlah siswa, guru, kelas, presensi, izin, dan akun dengan sumber. Login dengan akun lama. Coba QR lama pada hari kerja; cocokkan sampel laporan.
10. Bila sumber tidak memiliki superadmin aktif, buat melalui `php artisan app:create-admin` setelah impor.
11. Arahkan domain ke aplikasi baru setelah pengujian lokal/staging selesai. Simpan backup lama.

## Yang dipertahankan

| Sumber | Target |
|---|---|
| `tb_siswa`, `tb_guru` | ID, nomor identitas, nama, jenis kelamin, kontak, QR, RFID, poin |
| `tb_jurusan`, `tb_kelas` | ID, jurusan, kelas, wali kelas dan soft-delete lama |
| `tb_presensi_siswa/guru` | ID, tanggal, masuk/pulang, status, keterangan dan keterlambatan |
| `users` + `auth_identities` | ID user, username, email, hash password dan status aktif |
| `auth_groups_users` | Array roles Laravel |
| `tb_perizinan` | Pemohon, rentang tanggal, alasan, status, petugas dan bukti |
| `general_settings`, `tb_hari_libur` | Identitas sekolah, jam, hari kerja dan hari libur |
| `tb_audit_logs` | Log historis yang sudah tersedia |

Kolom baru yang belum ada pada SQL lama memakai default migration. Dump `db_absensi.sql` dalam ZIP sumber memiliki skema lebih lama daripada kode aplikasi; importer mendukung tabel opsional yang belum tersedia. Tabel inti wajib ada. Impor menolak target yang sudah berisi akun/master data untuk menghindari penggabungan ID yang keliru.

## Akun dan password

Shield `email_password.secret2` dipindah sebagai hash, bukan plaintext. Password bcrypt standar dari konfigurasi source dapat dipakai langsung. Akun yang soft-deleted dipindahkan sebagai nonaktif agar referensi riwayat tetap utuh. Username/hash hilang, role tak dikenal, atau relasi tidak valid membuat impor dibatalkan dengan pesan; jangan mengabaikannya. Migrasi hanya memetakan grup resmi; grant khusus pada `auth_permissions_users` perlu ditinjau ulang oleh administrator sebelum cutover. Riwayat login, remember-token, access-token, dan metadata framework lama tidak dimigrasikan.

Jika instalasi asal memakai algoritma hash nondefault, sesuaikan Laravel hashing atau reset password melalui superadmin. Untuk instalasi Shield dengan autentikasi tambahan/custom, verifikasi akun di staging.

## Konflik data

Unique index baru menolak dua presensi untuk orang dan tanggal yang sama, nomor identitas ganda, dan QR/RFID ganda. Importer **tidak menghapus atau memilih record secara otomatis**. Koreksi pada salinan database sumber, jalankan dry-run kembali, lalu impor. Kegagalan database menggulung balik seluruh impor target.

## Foto

`--photos` membaca `uploads/perizinan/<nama>` dan `uploads/logo/<nama>`. Bukti ditempatkan di `storage/app/private/perizinan`, logo di `storage/app/public/logos`. File yang dirujuk tetapi hilang membatalkan validasi. Bila lokasi sumber berbeda, susun salinan folder dengan struktur tersebut. Tanpa `--photos`, data tetap diimpor tetapi bukti/logo belum tersedia; salin manual ke lokasi target yang sesuai. Berkas database dan foto bukan satu transaksi filesystem, sehingga backup sumber tetap diperlukan saat transfer terganggu.

## Perubahan perilaku dan URL

- Scanner wajib login dan hanya role yang memiliki izin scan dapat menggunakannya.
- Portal cek mandiri membutuhkan kode QR selain NIS/NUPTK.
- Edit dan hapus memakai POST/PUT/DELETE + CSRF, bukan GET.
- `/presensi/siswa`, `/presensi/guru`, `/laporan`, `/qr`, `/perizinan` mengganti AJAX/endpoint khusus CodeIgniter.
- Laporan utama merupakan rekap per orang dalam rentang tanggal; ekspor CSV mencakup seluruh hasil, cetak browser mencakup halaman yang tampil.
- Backup SQL lama dibaca melalui database sumber/importer; backup Laravel menggunakan JSON terstruktur.
- UI ditulis ulang sebagai Blade AdminLTE 4; CSS/JavaScript Material Dashboard lama tidak dipakai.

## Rollback cutover

Arahkan domain kembali ke aplikasi dan database lama yang telah dibackup. Perubahan yang dibuat setelah cutover di Laravel tidak otomatis tersinkron ke CodeIgniter; ekspor dan rekonsiliasi data tersebut sebelum rollback bila sudah ada aktivitas baru.
