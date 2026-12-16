<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reset yang diminta: tidak menyalin, mencadangkan, atau mengonversi data presensi.
        Schema::dropIfExists('tb_presensi_kegiatan_siswa');
        Schema::dropIfExists('tb_presensi_kegiatan_guru');
        Schema::dropIfExists('tb_presensi_siswa');
        Schema::dropIfExists('tb_presensi_guru');

        foreach (['siswa', 'guru'] as $jenis) {
            Schema::create('tb_presensi_'.$jenis, function (Blueprint $tabel) use ($jenis) {
                $tabel->id('id_presensi');
                $tabel->foreignId('id_'.$jenis)->constrained('tb_'.$jenis, 'id_'.$jenis)->restrictOnDelete();
                $tabel->foreignId('id_kegiatan')->constrained('tb_kegiatan')->restrictOnDelete();
                if ($jenis === 'siswa') {
                    $tabel->foreignId('id_kelas')->nullable()->constrained('tb_kelas', 'id_kelas')->restrictOnDelete();
                }
                $tabel->date('tanggal');
                $tabel->foreignId('id_kehadiran')->constrained('tb_kehadiran', 'id_kehadiran')->restrictOnDelete();
                $tabel->time('jam')->nullable();
                $tabel->string('keterangan')->default('');
                $tabel->unsignedInteger('menit_keterlambatan')->default(0);
                $tabel->timestamps();
                $tabel->unique(['id_'.$jenis, 'id_kegiatan', 'tanggal'], 'unik_presensi_'.$jenis.'_kegiatan_tanggal');
                $tabel->index(['id_kegiatan', 'tanggal']);
            });
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Reset presensi bersifat permanen. Data lama telah dihapus dan tidak dapat dikembalikan dengan rollback.');
    }
};
