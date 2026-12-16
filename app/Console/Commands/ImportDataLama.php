<?php

namespace App\Console\Commands;

use App\Services\ImportDataLamaService;
use Illuminate\Console\Command;

class ImportDataLama extends Command
{
    protected $signature = 'app:import-legacy {--dry-run : Validasi lalu rollback} {--photos= : Folder public/uploads dari proyek lama}';

    protected $description = 'Impor database CodeIgniter / Shield ke database Laravel kosong';

    public function handle(ImportDataLamaService $service): int
    {
        try {
            $hasil = $service->importDataLama((bool) $this->option('dry-run'), $this->option('photos'));
        } catch (\Throwable $e) {
            $this->error('Impor dibatalkan: '.$e->getMessage());

            return 1;
        }
        $this->table(['Tabel', 'Jumlah'], collect($hasil['jumlah'])->map(fn ($jumlah, $tabel) => [$tabel, $jumlah])->values()->all());
        foreach ($hasil['peringatan'] as $pesan) {
            $this->warn($pesan);
        }
        $this->info($hasil['simulasi'] ? 'Validasi berhasil. Target tidak berubah.' : 'Impor selesai. Sumber tidak diubah.');

        return 0;
    }
}
