# Struktur aplikasi

Alur permintaan: **Route → Controller → Service → database/integrasi**, kemudian **Controller → view/respons**.

## Pembagian tanggung jawab

| Lapisan | Isi |
|---|---|
| routes/web.php | URL, HTTP method, middleware, fungsi controller eksplisit |
| app/Http/Controllers | Validasi input, pemanggilan Service, view, redirect, JSON, download |
| app/Http/Controllers/Validasi/ValidasiData.php | Aturan validasi bersama untuk form dan baris CSV |
| app/Services | Query, transaksi, perhitungan, batas akses, aturan bisnis, CSV/ZIP, QR, notifikasi |
| app/Models/Pengguna.php | Tabel users, hidden attributes, casts |
| resources/views | Blade AdminLTE |

Service tidak memanggil view(), response(), back() atau redirect(). Controller tidak mengerjakan query, transaksi, perhitungan rekap maupun akses filesystem. Pelanggaran aturan bisnis, misalnya QR ganda atau izin bertabrakan dengan presensi, tetap ditolak Service; controller memvalidasi format input sebelum memanggilnya.

## Pemetaan

| Controller | Fungsi contoh | Service |
|---|---|---|
| AutentikasiController | masuk(), keluar(), beranda() | AutentikasiService |
| BerandaController | berandaAdmin(), berandaGuru() | BerandaService |
| SiswaController | daftarSiswa(), simpanSiswa(), ubahSiswa() | SiswaService |
| GuruController | daftarGuru(), simpanGuru() | GuruService |
| KelasController | daftarKelas(), simpanKelas() | KelasService |
| JurusanController | daftarJurusan(), simpanJurusan() | JurusanService |
| PetugasController | daftarPetugas(), simpanPetugas() | PetugasService |
| HariLiburController | daftarHariLibur(), buatLiburAkhirPekan() | HariLiburService |
| ImportController | importSiswa(), importGuru(), importKelas(), importJurusan(), importHariLibur(), importPetugas() | CsvService + ImportService |
| PresensiController | catatScan(), daftarPresensiSiswa(), ubahPresensiGuru() | PresensiService |
| PerizinanController | ajukanIzin(), konfirmasiIzin() | PerizinanService |
| LaporanController | tampilkanLaporan(), cekKehadiranMandiri() | LaporanService |
| QrController | tampilkanQrSiswa(), unduhArsipQrGuru() | QrService |
| PengaturanController | tampilkanPengaturan(), simpanPengaturan() | PengaturanService |
| CadanganController | unduhCadanganDatabase(), pulihkanDatabase() | CadanganService |
| AuditController | daftarAudit() | AuditService |

## Contoh route

```php
Route::post('/admin/siswa/import', [ImportController::class, 'importSiswa'])
    ->middleware(['auth', 'permission:students.manage']);
```

Tidak ada Route::resource, parameter {resource}, atau config yang menentukan controller saat request masuk. URL sebelumnya tetap dipakai untuk menjaga kompatibilitas link/form.

## Alur importSiswa()

1. ImportController memvalidasi file CSV.
2. CsvService::bacaCsv() membaca header/baris menjadi array.
3. Controller memvalidasi setiap baris memakai aturanSiswa().
4. ImportService::importSiswa() menjalankan satu transaksi dan memanggil SiswaService::simpanSiswa().
5. Pelanggaran aturan bisnis/constraint membatalkan seluruh transaksi.
6. Controller mengembalikan redirect dengan pesan hasil.

## Model, CLI dan queue

Pengguna menggantikan model User, tetapi tetap memakai tabel users. AksesService menangani izin; CakupanDataService membatasi data wali kelas. Middleware PeriksaAkses dan Laravel Gate memakai service yang sama.

Command BuatAdmin dan ImportDataLama memanggil Service. Job KirimWhatsapp meneruskan tugas ke WhatsappService. Nama handle(), backoff(), casts(), register() dan boot() mengikuti kontrak Laravel. File bawaan seperti Controller.php, AppServiceProvider.php, composer.json dan nama migration yang sudah dapat tercatat di database dipertahankan.

## Pemeriksaan batas lapisan

ArsitekturTest memeriksa route spesifik, larangan facade DB/Storage/Hash dalam controller, larangan respons HTTP di Service, serta pemindahan logika akses dari model.
