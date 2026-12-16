<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class CsvService
{
    public function bacaCsv(string $lokasi, array $kolom, bool $akun = false): array
    {
        $file = fopen($lokasi, 'r');
        $hasil = [];
        try {
            $header = fgetcsv($file);
            if ($header) {
                $header[0] = ltrim($header[0], "\xEF\xBB\xBF");
            }
            if ($header !== array_keys($kolom)) {
                throw ValidationException::withMessages(['file' => 'Header CSV harus sama dengan template.']);
            }
            $nomor = 1;
            while (($baris = fgetcsv($file)) !== false) {
                $nomor++;
                if ($baris === [null]) {
                    continue;
                }
                if (count($baris) !== count($kolom)) {
                    throw ValidationException::withMessages(['file' => "Kolom tidak valid pada baris $nomor."]);
                }
                $data = array_combine(array_keys($kolom), array_map(fn ($nilai) => $nilai === '' ? null : $nilai, $baris));
                if ($akun) {
                    $data['roles'] = array_filter(explode(';', $data['roles'] ?? ''));
                }
                $hasil[$nomor] = $data;
            }
        } finally {
            fclose($file);
        }

        return $hasil;
    }

    public function buatCsv(array $kolom, array $baris = [], bool $bom = false): string
    {
        $file = fopen('php://temp', 'w+');
        try {
            if ($bom) {
                fwrite($file, "\xEF\xBB\xBF");
            } fputcsv($file, $kolom);
            foreach ($baris as $data) {
                fputcsv($file, array_map(fn ($nilai) => is_string($nilai) && preg_match('/^[=+@\-\t\r]/', $nilai) ? "'".$nilai : $nilai, $data));
            }
            rewind($file);

            return stream_get_contents($file);
        } finally {
            fclose($file);
        }
    }
}
