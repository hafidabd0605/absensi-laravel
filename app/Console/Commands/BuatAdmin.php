<?php

namespace App\Console\Commands;

use App\Services\PetugasService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BuatAdmin extends Command
{
    protected $signature = 'app:create-admin {username?}';

    protected $description = 'Buat superadmin tanpa password default';

    public function handle(PetugasService $service): int
    {
        $username = $this->argument('username') ?? $this->ask('Username');
        $email = $this->ask('Email (opsional)');
        $password = $this->secret('Password (minimal 12 karakter)');
        $v = Validator::make(compact('username', 'email', 'password'), ['username' => 'required|string|max:100|unique:users,username', 'email' => 'nullable|email|unique:users,email', 'password' => 'required|string|min:12']);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return 1;
        }
        $service->simpanPetugas(['name' => $username, 'username' => $username, 'email' => $email ?: null, 'password' => $password, 'roles' => ['superadmin'], 'active' => true]);
        $this->info('Superadmin dibuat.');

        return 0;
    }
}
