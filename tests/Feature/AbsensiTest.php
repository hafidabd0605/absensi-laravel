<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Services\CadanganService;
use App\Services\PresensiService;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AbsensiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->travelTo(Carbon::parse('2026-12-14 07:10:00', 'Asia/Jakarta'));
        DB::table('tb_jurusan')->insert(['id' => 1, 'jurusan' => 'RPL']);
        DB::table('tb_guru')->insert(['id_guru' => 1, 'nuptk' => 'G001', 'nama_guru' => 'Guru A', 'jenis_kelamin' => 'Perempuan', 'unique_code' => 'qr-guru']);
        DB::table('tb_kelas')->insert([['id_kelas' => 1, 'tingkat' => 'X', 'id_jurusan' => 1, 'index_kelas' => 'A', 'id_wali_kelas' => 1], ['id_kelas' => 2, 'tingkat' => 'X', 'id_jurusan' => 1, 'index_kelas' => 'B', 'id_wali_kelas' => null]]);
        DB::table('tb_siswa')->insert([['id_siswa' => 1, 'nis' => '001', 'nama_siswa' => 'Siswa A', 'id_kelas' => 1, 'jenis_kelamin' => 'Laki-laki', 'unique_code' => 'qr-a', 'rfid_code' => 'rfid-a'], ['id_siswa' => 2, 'nis' => '002', 'nama_siswa' => 'Siswa B', 'id_kelas' => 2, 'jenis_kelamin' => 'Perempuan', 'unique_code' => 'qr-b', 'rfid_code' => null]]);
    }

    private function user(string $role = 'superadmin'): Pengguna
    {
        return Pengguna::create(['name' => $role, 'username' => $role, 'password' => 'password-test-123', 'roles' => [$role], 'active' => true, 'id_guru' => $role === 'guru' ? 1 : null]);
    }

    public function test_guest_and_login_controls(): void
    {
        $u = $this->user();
        $this->get('/scan')->assertRedirect('/login');
        $this->get('/login')->assertOk();
        $this->post('/login', ['username' => $u->username, 'password' => 'wrong'])->assertSessionHasErrors();
        $this->post('/login', ['username' => $u->username, 'password' => 'password-test-123'])->assertRedirect('/scan');
        $this->assertAuthenticatedAs($u);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_disabled_account_cannot_login(): void
    {
        $u = $this->user();
        $u->update(['active' => false]);
        $this->post('/login', ['username' => $u->username, 'password' => 'password-test-123'])->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_admin_pages_render(): void
    {
        $this->actingAs($this->user());
        foreach (['/admin', '/admin/siswa', '/admin/guru', '/admin/kelas', '/admin/jurusan', '/admin/holiday', '/admin/petugas', '/admin/general-settings', '/admin/backup', '/admin/audit-log', '/presensi/siswa', '/presensi/guru', '/laporan', '/qr', '/perizinan', '/scan', '/admin/siswa/create', '/admin/guru/create', '/admin/kelas/create', '/admin/petugas/create', '/admin/siswa/1/edit'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_scan_in_out_duplicates_and_points(): void
    {
        $this->actingAs($this->user('scanner'));
        $this->postJson('/scan/cek', ['unique_code' => 'rfid-a', 'waktu' => 'pulang'])->assertUnprocessable();
        $this->postJson('/scan/cek', ['unique_code' => 'rfid-a', 'waktu' => 'masuk'])->assertOk();
        $this->assertDatabaseHas('tb_presensi_siswa', ['id_siswa' => 1, 'menit_keterlambatan' => 10, 'id_kehadiran' => 1]);
        $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 1, 'poin_pelanggaran' => 1]);
        $this->postJson('/scan/cek', ['unique_code' => 'qr-a', 'waktu' => 'masuk'])->assertUnprocessable();
        $this->travelTo(Carbon::parse('2026-12-14 15:00:00', 'Asia/Jakarta'));
        $this->postJson('/scan/cek', ['unique_code' => 'qr-a', 'waktu' => 'pulang'])->assertOk();
        $this->postJson('/scan/cek', ['unique_code' => 'qr-a', 'waktu' => 'pulang'])->assertUnprocessable();
        $this->assertDatabaseCount('tb_presensi_siswa', 1);
    }

    public function test_invalid_holiday_and_weekend_scans(): void
    {
        $this->actingAs($this->user('scanner'));
        $this->postJson('/scan/cek', ['unique_code' => 'invalid', 'waktu' => 'masuk'])->assertUnprocessable();
        DB::table('tb_hari_libur')->insert(['tanggal' => '2026-12-14', 'keterangan' => 'Libur']);
        $this->postJson('/scan/cek', ['unique_code' => 'qr-a', 'waktu' => 'masuk'])->assertUnprocessable();
        $this->travelTo(Carbon::parse('2026-12-19 08:00:00'));
        $this->postJson('/scan/cek', ['unique_code' => 'qr-a', 'waktu' => 'masuk'])->assertUnprocessable();
        $this->assertDatabaseCount('tb_presensi_siswa', 0);
    }

    public function test_scanner_and_principal_cannot_mutate_admin_data(): void
    {
        $u = $this->user('scanner');
        $this->actingAs($u)->get('/admin/siswa')->assertForbidden();
        $this->get('/laporan')->assertForbidden();
        $this->get('/qr')->assertForbidden();
        $this->get('/perizinan')->assertForbidden();
        $u->update(['roles' => ['kepsek']]);
        $this->actingAs($u)->get('/laporan')->assertOk();
        $this->post('/presensi/siswa/1', [])->assertForbidden();
        $this->get('/scan')->assertForbidden();
    }

    public function test_teacher_scope_on_lists_edits_reports_qr_and_permits(): void
    {
        $this->actingAs($this->user('guru'));
        $this->get('/teacher')->assertOk();
        $this->get('/presensi/siswa')->assertSee('Siswa A')->assertDontSee('Siswa B');
        $data = ['tanggal' => '2026-12-14', 'id_kehadiran' => 2];
        $this->post('/presensi/siswa/2', $data)->assertNotFound();
        $this->post('/presensi/guru/1', $data)->assertForbidden();
        $this->post('/presensi/siswa/1', $data)->assertRedirect();
        $this->get('/laporan')->assertSee('Siswa A')->assertDontSee('Siswa B');
        $this->get('/qr?type=guru')->assertOk();
        $this->get('/qr/siswa/1')->assertForbidden();
        $id = DB::table('tb_perizinan')->insertGetId(['id_siswa' => 2, 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15', 'tipe_izin' => 'Sakit', 'alasan' => 'Demam']);
        $this->post("/perizinan/$id", ['status' => 'Disetujui'])->assertNotFound();
        $this->get("/perizinan/$id/bukti")->assertNotFound();
    }

    public function test_manual_edit_corrects_points_and_rejects_future_dates(): void
    {
        $this->actingAs($this->user());
        app(PresensiService::class)->catatScan('qr-a', 'masuk');
        $this->post('/presensi/siswa/1', ['tanggal' => '2026-12-14', 'id_kehadiran' => 2, 'keterangan' => 'Sakit'])->assertRedirect();
        $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 1, 'poin_pelanggaran' => 0]);
        $this->assertDatabaseHas('tb_presensi_siswa', ['id_siswa' => 1, 'jam_masuk' => null]);
        $this->post('/presensi/siswa/1', ['tanggal' => '2026-12-20', 'id_kehadiran' => 1])->assertSessionHasErrors('tanggal');
    }

    public function test_crud_rejects_rfid_collision_and_generates_qr(): void
    {
        $this->actingAs($this->user());
        $data = ['nis' => '003', 'nama_siswa' => 'Siswa C', 'id_kelas' => 1, 'jenis_kelamin' => 'Perempuan'];
        $this->post('/admin/siswa', $data)->assertRedirect('/admin/siswa');
        $this->assertNotEmpty(DB::table('tb_siswa')->where('nis', '003')->value('unique_code'));
        $this->post('/admin/guru', ['nuptk' => 'G002', 'nama_guru' => 'Guru B', 'jenis_kelamin' => 'Perempuan', 'rfid_code' => 'rfid-a'])->assertSessionHasErrors('rfid_code');
        $this->delete('/admin/kelas/1')->assertSessionHasErrors('data');
    }

    public function test_csv_is_atomic(): void
    {
        $this->actingAs($this->user());
        $csv = "nis,nama_siswa,id_kelas,jenis_kelamin,no_hp,rfid_code\n003,Siswa C,1,Perempuan,,\n004,Siswa D,999,Perempuan,,\n";
        $this->post('/admin/siswa/import', ['file' => UploadedFile::fake()->createWithContent('data.csv', $csv)])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('tb_siswa', ['nis' => '003']);
    }

    public function test_public_permit_is_pending_and_proof_private(): void
    {
        Storage::fake('local');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a4V8AAAAASUVORK5CYII=');
        $this->post('/izin/submit', ['type' => 'siswa', 'nomor' => '001', 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-15', 'tipe_izin' => 'Sakit', 'alasan' => 'Demam', 'bukti' => UploadedFile::fake()->createWithContent('bukti.png', $png)])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('tb_perizinan', ['id_siswa' => 1, 'status' => 'Pending']);
        $this->assertDatabaseCount('tb_presensi_siswa', 0);
        $p = DB::table('tb_perizinan')->first();
        $this->get('/perizinan/'.$p->id_perizinan.'/bukti')->assertRedirect('/login');
    }

    public function test_approval_records_attendance_and_rejects_repeated_decision(): void
    {
        $this->actingAs($this->user());
        $id = DB::table('tb_perizinan')->insertGetId(['id_siswa' => 1, 'tanggal_mulai' => '2026-12-15', 'tanggal_selesai' => '2026-12-16', 'tipe_izin' => 'Izin', 'alasan' => 'Keluarga']);
        $this->post("/perizinan/$id", ['status' => 'Disetujui'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tb_presensi_siswa', 2);
        $this->post("/perizinan/$id", ['status' => 'Ditolak'])->assertSessionHasErrors('status');
    }

    public function test_approval_does_not_overwrite_scan(): void
    {
        $this->actingAs($this->user());
        app(PresensiService::class)->catatScan('qr-a', 'masuk');
        $id = DB::table('tb_perizinan')->insertGetId(['id_siswa' => 1, 'tanggal_mulai' => '2026-12-14', 'tanggal_selesai' => '2026-12-14', 'tipe_izin' => 'Izin', 'alasan' => 'Keluarga']);
        $this->post("/perizinan/$id", ['status' => 'Disetujui'])->assertSessionHasErrors('status');
        $this->assertDatabaseHas('tb_perizinan', ['id_perizinan' => $id, 'status' => 'Pending']);
        $this->assertDatabaseHas('tb_presensi_siswa', ['id_siswa' => 1, 'id_kehadiran' => 1]);
    }

    public function test_report_alfa_only_after_close_and_excludes_holiday(): void
    {
        $this->actingAs($this->user());
        $this->get('/laporan?from=2026-12-14&to=2026-12-14')->assertViewHas('rows', fn ($rows) => $rows[0]['alfa'] === 0 && $rows[0]['belum_scan'] === 1);
        $this->travelTo(Carbon::parse('2026-12-14 16:00:00'));
        $this->get('/laporan?from=2026-12-14&to=2026-12-14')->assertViewHas('rows', fn ($rows) => $rows[0]['alfa'] === 1);
        DB::table('tb_hari_libur')->insert(['tanggal' => '2026-12-14', 'keterangan' => 'Libur']);
        $this->get('/laporan?from=2026-12-14&to=2026-12-14')->assertViewHas('rows', fn ($rows) => $rows[0]['alfa'] === 0);
    }

    public function test_qr_svg_and_csv_export(): void
    {
        $this->actingAs($this->user());
        $this->get('/qr/siswa/1')->assertOk()->assertHeader('Content-Type', 'image/svg+xml')->assertSee('<svg', false);
        $this->get('/laporan?export=csv')->assertDownload();
        $this->get('/qr/siswa/zip')->assertDownload();
    }

    public function test_self_check_needs_secret(): void
    {
        $this->post('/cek-kehadiran/view', ['type' => 'siswa', 'nomor' => '001', 'unique_code' => 'wrong', 'month' => '2026-12'])->assertSessionHasErrors();
        $this->post('/cek-kehadiran/view', ['type' => 'siswa', 'nomor' => '001', 'unique_code' => 'qr-a', 'month' => '2026-12'])->assertOk()->assertSee('Siswa A');
    }

    public function test_backup_roundtrip_and_rollback_on_broken_relations(): void
    {
        $this->user();
        $backup = CadanganService::eksporData();
        DB::table('tb_siswa')->where('id_siswa', 1)->update(['nama_siswa' => 'Changed']);
        CadanganService::pulihkanData($backup);
        $this->assertDatabaseHas('tb_siswa', ['nama_siswa' => 'Siswa A']);
        $bad = $backup;
        $bad['tables']['tb_siswa'][0]['id_kelas'] = 999;
        try {
            CadanganService::pulihkanData($bad);
            $this->fail('Should fail foreign key validation');
        } catch (QueryException $e) {
            $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 1, 'id_kelas' => 1]);
        }
    }

    public function test_restore_requires_password_and_explicit_confirmation(): void
    {
        $this->actingAs($this->user());
        $this->post('/admin/backup/database', ['password' => 'wrong', 'confirmation' => 'NO'])->assertSessionHasErrors(['password', 'confirmation']);
    }

    public function test_photo_zip_rejects_traversal(): void
    {
        $this->actingAs($this->user());
        $tmp = tempnam(sys_get_temp_dir(), 'test');
        $z = new \ZipArchive;
        $z->open($tmp, \ZipArchive::OVERWRITE);
        $z->addFromString('../evil.php', '<?php');
        $z->close();
        $this->post('/admin/backup/photos', ['password' => 'password-test-123', 'file' => new UploadedFile($tmp, 'photos.zip', 'application/zip', null, true)])->assertUnprocessable();
        @unlink($tmp);
    }

    public function test_audit_never_records_password(): void
    {
        $this->actingAs($this->user());
        $this->post('/admin/petugas', ['name' => 'Operator', 'username' => 'operator', 'password' => 'secret-password-123', 'roles' => ['scanner'], 'active' => 1])->assertSessionHasNoErrors();
        $audit = DB::table('tb_audit_logs')->latest('id')->first();
        $this->assertStringNotContainsString('password', $audit->data_baru);
    }

    public function test_import_siswa_duplikat_dalam_file_dibatalkan_seluruhnya(): void
    {
        $this->actingAs($this->user());
        $csv = "nis,nama_siswa,id_kelas,jenis_kelamin,no_hp,rfid_code\n003,Siswa C,1,Perempuan,,\n003,Siswa D,1,Perempuan,,\n";
        $this->post('/admin/siswa/import', ['file' => UploadedFile::fake()->createWithContent('siswa.csv', $csv)])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('tb_siswa', ['nis' => '003']);
    }

    public function test_import_siswa_dan_guru_memakai_fungsi_terpisah(): void
    {
        $this->actingAs($this->user());
        $this->post('/admin/siswa/import', ['file' => UploadedFile::fake()->createWithContent('siswa.csv', "nis,nama_siswa,id_kelas,jenis_kelamin,no_hp,rfid_code\n003,Siswa C,1,Perempuan,,\n")])->assertSessionHasNoErrors();
        $this->post('/admin/guru/import', ['file' => UploadedFile::fake()->createWithContent('guru.csv', "nuptk,nama_guru,jenis_kelamin,alamat,no_hp,rfid_code\nG002,Guru B,Perempuan,,,\n")])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('tb_siswa', ['nis' => '003']);
        $this->assertDatabaseHas('tb_guru', ['nuptk' => 'G002']);
    }

    public function test_import_petugas_dan_rollback_pelanggaran_peran(): void
    {
        $this->actingAs($this->user());
        $header = "name,username,email,password,roles,active,id_guru\n";
        $this->post('/admin/petugas/import', ['file' => UploadedFile::fake()->createWithContent('petugas.csv', $header."Petugas A,petugas-a,,password-test-123,scanner,1,\n")])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['username' => 'petugas-a']);
        $this->post('/admin/petugas/import', ['file' => UploadedFile::fake()->createWithContent('petugas.csv', $header."Petugas B,petugas-b,,password-test-123,scanner,1,\nGuru B,guru-b,,password-test-123,guru,1,\n")])->assertSessionHasErrors('file');
        $this->assertDatabaseMissing('users', ['username' => 'petugas-b']);
    }

    public function test_formulir_dan_template_setiap_controller(): void
    {
        $this->actingAs($this->user());
        foreach (['siswa', 'guru', 'kelas', 'jurusan', 'holiday', 'petugas'] as $jenis) {
            $this->get('/admin/'.$jenis.'/create')->assertOk();
            $this->get('/admin/'.$jenis.'/template')->assertDownload();
        }
        $this->get('/izin')->assertOk();
        $this->get('/cek-kehadiran')->assertOk();
        $this->get('/admin/tidak-ada')->assertNotFound();
    }

    public function test_ubah_siswa_dan_hapus_terpilih_tetap_transaksional(): void
    {
        $this->actingAs($this->user());
        $this->put('/admin/siswa/1', ['nis' => '001', 'nama_siswa' => 'Nama Baru', 'id_kelas' => 1, 'jenis_kelamin' => 'Laki-laki'])->assertRedirect('/admin/siswa');
        $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 1, 'nama_siswa' => 'Nama Baru']);
        app(PresensiService::class)->catatScan('qr-a', 'masuk');
        $this->post('/admin/siswa/bulk-delete', ['ids' => [2, 1]])->assertSessionHasErrors('ids');
        $this->assertDatabaseHas('tb_siswa', ['id_siswa' => 2]);
    }
}
