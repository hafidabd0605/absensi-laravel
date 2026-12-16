<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class AuditService
{
    public static function catat(string $action, string $table, ?int $id = null, $old = null, $new = null): void
    {
        foreach (['password', 'remember_token'] as $secret) {
            if (is_array($old)) {
                unset($old[$secret]);
            } if (is_array($new)) {
                unset($new[$secret]);
            }
        }
        DB::table('tb_audit_logs')->insert(['id_user' => auth()->id(), 'aksi' => $action, 'tabel' => $table, 'id_record' => $id, 'data_lama' => $old ? json_encode($old) : null, 'data_baru' => $new ? json_encode($new) : null, 'ip_address' => app()->runningInConsole() ? null : request()->ip(), 'created_at' => now()]);
    }

    public function daftarAudit()
    {
        return DB::table('tb_audit_logs')->orderByDesc('id')->paginate(50);
    }
}
