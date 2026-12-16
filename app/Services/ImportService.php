<?php

namespace App\Services;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportService
{
    public function importSiswa(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(SiswaService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanSiswa($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }

    public function importGuru(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(GuruService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanGuru($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }

    public function importKelas(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(KelasService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanKelas($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }

    public function importJurusan(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(JurusanService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanJurusan($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }

    public function importHariLibur(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(HariLiburService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanHariLibur($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }

    public function importPetugas(array $baris, int $idPengguna): void
    {
        DB::transaction(function () use ($baris, $idPengguna) {
            $service = app(PetugasService::class);
            foreach ($baris as $nomor => $data) {
                try {
                    $service->simpanPetugas($data, null, $idPengguna);
                } catch (ValidationException $e) {
                    throw ValidationException::withMessages(['file' => "Baris $nomor: ".implode(' ', array_merge(...array_values($e->errors())))]);
                } catch (QueryException $e) {
                    if (in_array((string) $e->getCode(), ['23000', '23505', '23503'])) {
                        throw ValidationException::withMessages(['file' => "Baris $nomor: data duplikat atau relasi tidak valid. Seluruh impor dibatalkan."]);
                    }
                    throw $e;
                }
            }
        });
    }
}
