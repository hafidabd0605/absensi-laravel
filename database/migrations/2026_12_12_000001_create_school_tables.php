<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tb_jurusan', function (Blueprint $t) {
            $t->id();
            $t->string('jurusan', 32)->unique();
            $t->timestamps();
            $t->softDeletes();
        });
        Schema::create('tb_guru', function (Blueprint $t) {
            $t->id('id_guru');
            $t->string('nuptk', 24)->unique();
            $t->string('nama_guru');
            $t->string('jenis_kelamin');
            $t->text('alamat')->nullable();
            $t->string('no_hp', 32)->nullable();
            $t->string('unique_code', 64)->unique();
            $t->string('rfid_code', 100)->nullable()->unique();
        });
        Schema::create('tb_kelas', function (Blueprint $t) {
            $t->id('id_kelas');
            $t->string('tingkat', 10);
            $t->foreignId('id_jurusan')->constrained('tb_jurusan')->restrictOnDelete();
            $t->string('index_kelas', 5);
            $t->foreignId('id_wali_kelas')->nullable()->constrained('tb_guru', 'id_guru')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
            $t->unique(['tingkat', 'id_jurusan', 'index_kelas']);
        });
        Schema::create('tb_siswa', function (Blueprint $t) {
            $t->id('id_siswa');
            $t->string('nis', 16)->unique();
            $t->string('nama_siswa');
            $t->foreignId('id_kelas')->constrained('tb_kelas', 'id_kelas')->restrictOnDelete();
            $t->string('jenis_kelamin');
            $t->string('no_hp', 32)->nullable();
            $t->string('unique_code', 64)->unique();
            $t->string('rfid_code', 100)->nullable()->unique();
            $t->unsignedInteger('poin_pelanggaran')->default(0);
        });
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('username', 100)->unique();
            $t->string('email')->nullable()->unique();
            $t->string('password');
            $t->json('roles');
            $t->boolean('active')->default(true);
            $t->foreignId('id_guru')->nullable()->constrained('tb_guru', 'id_guru')->nullOnDelete();
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::create('tb_kehadiran', function (Blueprint $t) {
            $t->id('id_kehadiran');
            $t->string('kehadiran');
        });
        foreach (['siswa', 'guru'] as $type) {
            Schema::create("tb_presensi_$type", function (Blueprint $t) use ($type) {
                $t->id('id_presensi');
                $t->foreignId("id_$type")->constrained("tb_$type", "id_$type")->restrictOnDelete();
                if ($type === 'siswa') {
                    $t->foreignId('id_kelas')->nullable()->constrained('tb_kelas', 'id_kelas')->restrictOnDelete();
                } $t->date('tanggal');
                $t->time('jam_masuk')->nullable();
                $t->time('jam_keluar')->nullable();
                $t->foreignId('id_kehadiran')->constrained('tb_kehadiran', 'id_kehadiran');
                $t->string('keterangan')->default('');
                $t->unsignedInteger('menit_keterlambatan')->default(0);
                $t->unique(["id_$type", 'tanggal']);
            });
        }
        Schema::create('tb_perizinan', function (Blueprint $t) {
            $t->id('id_perizinan');
            $t->foreignId('id_siswa')->nullable()->constrained('tb_siswa', 'id_siswa')->restrictOnDelete();
            $t->foreignId('id_guru')->nullable()->constrained('tb_guru', 'id_guru')->restrictOnDelete();
            $t->date('tanggal_mulai');
            $t->date('tanggal_selesai');
            $t->string('tipe_izin');
            $t->text('alasan');
            $t->string('bukti')->nullable();
            $t->string('status')->default('Pending');
            $t->foreignId('id_petugas')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('tb_hari_libur', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->unique();
            $t->string('keterangan');
            $t->timestamps();
        });
        Schema::create('general_settings', function (Blueprint $t) {
            $t->id();
            $t->string('school_name');
            $t->string('school_year');
            $t->string('logo')->nullable();
            $t->string('copyright')->nullable();
            $t->time('jam_masuk_limit')->default('07:00:00');
            $t->time('jam_pulang_standard')->default('15:00:00');
            $t->string('hari_kerja')->default('1,2,3,4,5');
        });
        Schema::create('tb_audit_logs', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('id_user')->nullable();
            $t->string('aksi');
            $t->string('tabel', 100);
            $t->unsignedBigInteger('id_record')->nullable();
            $t->text('data_lama')->nullable();
            $t->text('data_baru')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->timestamp('created_at')->nullable();
        });
        Schema::create('jobs', function (Blueprint $t) {
            $t->id();
            $t->string('queue')->index();
            $t->longText('payload');
            $t->unsignedTinyInteger('attempts');
            $t->unsignedInteger('reserved_at')->nullable();
            $t->unsignedInteger('available_at');
            $t->unsignedInteger('created_at');
        });
        Schema::create('failed_jobs', function (Blueprint $t) {
            $t->id();
            $t->string('uuid')->unique();
            $t->text('connection');
            $t->text('queue');
            $t->longText('payload');
            $t->longText('exception');
            $t->timestamp('failed_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['failed_jobs', 'jobs', 'tb_audit_logs', 'general_settings', 'tb_hari_libur', 'tb_perizinan', 'tb_presensi_siswa', 'tb_presensi_guru', 'tb_kehadiran', 'users', 'tb_siswa', 'tb_kelas', 'tb_guru', 'tb_jurusan'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
