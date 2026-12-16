<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 100)->unique();
            $table->string('kode_lama', 10)->nullable()->unique();
            $table->timestamps();
        });
        Schema::create('tb_jadwal_kegiatan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_kegiatan')->constrained('tb_kegiatan')->restrictOnDelete();
            $table->date('tanggal_perubahan');
            $table->date('berlaku_mulai');
            $table->string('hari', 13);
            $table->time('jam_selesai')->default('23:59:59');
            $table->timestamps();
            $table->unique(['id_kegiatan', 'berlaku_mulai']);
        });
        // Preserve the old weekday setting for historical dates. Each activity now owns its schedule.
        $hari = DB::table('general_settings')->value('hari_kerja') ?: '1,2,3,4,5';
        foreach (['masuk' => 'Masuk', 'pulang' => 'Pulang'] as $kode => $nama) {
            $id = DB::table('tb_kegiatan')->insertGetId(['nama' => $nama, 'kode_lama' => $kode, 'created_at' => now(), 'updated_at' => now()]);
            DB::table('tb_jadwal_kegiatan')->insert(['id_kegiatan' => $id, 'tanggal_perubahan' => '1000-01-01', 'berlaku_mulai' => '1000-01-01', 'hari' => $hari, 'jam_selesai' => DB::table('general_settings')->value('jam_pulang_standard') ?: '15:00:00', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tb_jadwal_kegiatan');
        Schema::dropIfExists('tb_kegiatan');
    }
};
