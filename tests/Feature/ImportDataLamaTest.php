<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ImportDataLamaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['database.connections.legacy' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true]]);
        DB::purge('legacy');
        $s = Schema::connection('legacy');
        $s->create('tb_jurusan', function (Blueprint $t) {
            $t->id();
            $t->string('jurusan');
        });
        $s->create('tb_guru', function (Blueprint $t) {
            $t->id('id_guru');
            $t->string('nuptk');
            $t->string('nama_guru');
            $t->string('jenis_kelamin');
            $t->string('unique_code');
        });
        $s->create('tb_kelas', function (Blueprint $t) {
            $t->id('id_kelas');
            $t->string('tingkat');
            $t->integer('id_jurusan');
            $t->string('index_kelas');
        });
        $s->create('tb_siswa', function (Blueprint $t) {
            $t->id('id_siswa');
            $t->string('nis');
            $t->string('nama_siswa');
            $t->integer('id_kelas');
            $t->string('jenis_kelamin');
            $t->string('unique_code');
            $t->string('rfid_code')->nullable();
        });
        $s->create('users', function (Blueprint $t) {
            $t->id();
            $t->string('username');
            $t->boolean('active');
        });
        $s->create('auth_identities', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id');
            $t->string('type');
            $t->string('secret');
            $t->string('secret2');
        });
        $s->create('auth_groups_users', function (Blueprint $t) {
            $t->id();
            $t->integer('user_id');
            $t->string('group');
        });
        $s->create('tb_presensi_siswa', function (Blueprint $t) {
            $t->id('id_presensi');
            $t->integer('id_siswa');
            $t->integer('id_kelas');
            $t->date('tanggal');
            $t->integer('id_kehadiran');
            $t->time('jam_masuk');
        });
        $db = DB::connection('legacy');
        $db->table('tb_jurusan')->insert(['id' => 7, 'jurusan' => 'RPL']);
        $db->table('tb_guru')->insert(['id_guru' => 8, 'nuptk' => 'G001', 'nama_guru' => 'Guru Lama', 'jenis_kelamin' => 'Perempuan', 'unique_code' => 'original-teacher-qr']);
        $db->table('tb_kelas')->insert(['id_kelas' => 9, 'tingkat' => 'X', 'id_jurusan' => 7, 'index_kelas' => 'A']);
        $db->table('tb_siswa')->insert(['id_siswa' => 10, 'nis' => '001', 'nama_siswa' => 'Siswa Lama', 'id_kelas' => 9, 'jenis_kelamin' => 'Laki-laki', 'unique_code' => 'original-student-qr', 'rfid_code' => '']);
        $db->table('users')->insert(['id' => 11, 'username' => 'legacy-admin', 'active' => 1]);
        $db->table('auth_identities')->insert(['user_id' => 11, 'type' => 'email_password', 'secret' => 'admin@example.test', 'secret2' => Hash::make('legacy-password-123')]);
        $db->table('auth_groups_users')->insert(['user_id' => 11, 'group' => 'superadmin']);
        $db->table('tb_presensi_siswa')->insert(['id_presensi' => 12, 'id_siswa' => 10, 'id_kelas' => 9, 'tanggal' => '2026-12-01', 'id_kehadiran' => 1, 'jam_masuk' => '06:55:00']);
    }

    public function test_dry_run_does_not_modify_target_and_real_import_preserves_login_qr_history(): void
    {
        $this->artisan('app:import-legacy', ['--dry-run' => true])->assertExitCode(0);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tb_siswa', 0);
        $this->artisan('app:import-legacy')->assertExitCode(0);
        $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 10, 'unique_code' => 'original-student-qr', 'rfid_code' => null]);
        $this->assertDatabaseHas('tb_presensi_siswa', ['id_presensi' => 12, 'tanggal' => '2026-12-01']);
        $this->post('/login', ['username' => 'legacy-admin', 'password' => 'legacy-password-123'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
        $this->assertSame(1, DB::connection('legacy')->table('tb_siswa')->count());
        $this->artisan('app:import-legacy')->assertExitCode(1);
    }

    public function test_duplicate_attendance_rolls_back_entire_import(): void
    {
        DB::connection('legacy')->table('tb_presensi_siswa')->insert(['id_presensi' => 13, 'id_siswa' => 10, 'id_kelas' => 9, 'tanggal' => '2026-12-01', 'id_kehadiran' => 1, 'jam_masuk' => '07:00:00']);
        $this->artisan('app:import-legacy')->assertExitCode(1);
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('tb_siswa', 0);
        $this->assertDatabaseCount('tb_jurusan', 0);
    }
}
