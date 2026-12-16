<?php

namespace App\Services;

use App\Models\Pengguna;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class QrService
{
    private const UKURAN = 300;      // sisi QR (px)
    private const TINGGI_TEKS = 80;  // area teks di bawah QR (px)

    private function cakupanQr(Pengguna $pengguna, string $type)
    {
        abort_unless(in_array($type, ['siswa', 'guru']), 404);
        if (AksesService::boleh($pengguna, 'qr.generate')) {
            return DB::table("tb_$type");
        }
        abort_unless($type === 'guru' && $pengguna->id_guru && AksesService::boleh($pengguna, 'teacher.access'), 403);

        return DB::table('tb_guru')->where('id_guru', $pengguna->id_guru);
    }

    /** Kolom yang dibutuhkan untuk kartu: id, nama, nomor (NIS/NUPTK), kode */
    private function kolomKartu(string $type): array
    {
        return $type === 'siswa'
            ? ['id_siswa', 'nama_siswa', 'nis', 'unique_code']
            : ['id_guru', 'nama_guru', 'nuptk', 'unique_code'];
    }

    private function nomorKolom(string $type): string
    {
        return $type === 'siswa' ? 'nis' : 'nuptk';
    }

    // ---------- render kartu ----------

    private function fontPath(): string
    {
        // Font bawaan endroid/qr-code. Kalau tidak ada, taruh TTF sendiri di resources/fonts/
        foreach (
            [
                resource_path('fonts/NotoSans-Regular.ttf'),
                base_path('vendor/endroid/qr-code/assets/noto_sans.otf'),
            ] as $path
        ) {
            if (is_file($path)) {
                return $path;
            }
        }

        throw new \RuntimeException('Font untuk kartu QR tidak ditemukan.');
    }

    private function lebarTeks(string $teks, int $ukuran): int
    {
        $box = imagettfbbox($ukuran, 0, $this->fontPath(), $teks);

        return $box[2] - $box[0];
    }

    /** Tulis teks rata tengah; dipotong dengan "…" kalau melebihi lebar kartu */
    private function teksTengah($img, string $teks, int $ukuran, int $baseline, int $warna, int $lebarKartu): void
    {
        $maks = $lebarKartu - 20;
        $asli = $teks;
        $n = mb_strlen($asli);

        while ($n > 1 && $this->lebarTeks($teks, $ukuran) > $maks) {
            $n--;
            $teks = rtrim(mb_substr($asli, 0, $n)) . '…';
        }

        $x = (int) (($lebarKartu - $this->lebarTeks($teks, $ukuran)) / 2);
        imagettftext($img, $ukuran, 0, max(0, $x), $baseline, $warna, $this->fontPath(), $teks);
    }

    private function renderKartu(string $kode, string $nama, string $nomor): string
    {
        $qrPng = (new PngWriter)->write(new QrCode(data: $kode, size: self::UKURAN, margin: 10))->getString();
        $qr = imagecreatefromstring($qrPng);
        $w = imagesx($qr);
        $h = imagesy($qr);

        $img = imagecreatetruecolor($w, $h + self::TINGGI_TEKS);
        $putih = imagecolorallocate($img, 255, 255, 255);
        $hitam = imagecolorallocate($img, 0, 0, 0);
        $abu = imagecolorallocate($img, 85, 85, 85);

        imagefill($img, 0, 0, $putih);
        imagecopy($img, $qr, 0, 0, 0, 0, $w, $h);

        $this->teksTengah($img, $nama, 15, $h + 25, $hitam, $w);
        if ($nomor !== '') {
            $this->teksTengah($img, $nomor, 13, $h + 52, $abu, $w);
        }

        ob_start();
        imagepng($img);

        return ob_get_clean();
    }

    /**
     * Ambil kartu PNG dari disk; kalau belum ada, generate lalu simpan.
     * Nama file = hash(kode + nama + nomor + ukuran), jadi kode asli tidak muncul di filesystem
     * dan kartu otomatis dibuat ulang bila nama/nomor berubah.
     */
    private function kartuPng(object $p, string $type): string
    {
        $nama = (string) $p->{"nama_$type"};
        $nomor = (string) ($p->{$this->nomorKolom($type)} ?? '');

        $disk = Storage::disk('local');
        $path = 'qr/' . self::UKURAN . '/' . sha1($p->unique_code . '|' . $nama . '|' . $nomor . '|' . self::UKURAN) . '.png';

        if ($disk->exists($path)) {
            return $disk->get($path);
        }

        $png = $this->renderKartu($p->unique_code, $nama, $nomor);
        $disk->put($path, $png);

        return $png;
    }

    // ---------- public API ----------

    public function daftarQr(array $filter, Pengguna $pengguna): array
    {
        $bolehSemua = AksesService::boleh($pengguna, 'qr.generate');
        $type = $filter['type'] ?? ($bolehSemua ? 'siswa' : 'guru');

        $q = $this->cakupanQr($pengguna, $type);
        if ($type === 'siswa' && ! empty($filter['id_kelas'])) {
            $q->where('id_kelas', $filter['id_kelas']);
        }

        $people = $q->select($this->kolomKartu($type))
            ->orderBy("nama_$type")
            ->paginate(24)
            ->withQueryString()
            ->through(function ($p) use ($type) {
                $p->qr = 'data:image/png;base64,' . base64_encode($this->kartuPng($p, $type));
                unset($p->unique_code); // jangan ikut ke view

                return $p;
            });

        return ['type' => $type, 'people' => $people];
    }

    private function buatGambarQr(string $type, int $id, Pengguna $pengguna): string
    {
        $p = $this->cakupanQr($pengguna, $type)
            ->where("id_$type", $id)
            ->select($this->kolomKartu($type))
            ->firstOrFail();

        return $this->kartuPng($p, $type);
    }

    private function buatArsipQr(string $type, Pengguna $pengguna): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'qr-');
        $zip = new \ZipArchive;
        $zip->open($tmp, \ZipArchive::CREATE | \ZipArchive::OVERWRITE);

        $rows = $this->cakupanQr($pengguna, $type)->select($this->kolomKartu($type))->cursor();
        foreach ($rows as $p) {
            $zip->addFromString($p->{"nama_$type"} . "-" . $type . '-' . $p->{"id_$type"} . '.png', $this->kartuPng($p, $type));
        }

        if (! $zip->numFiles) {
            $zip->addFromString('README.txt', 'Belum ada data untuk QR.');
        }
        $zip->close();

        return $tmp;
    }

    public function gambarQrSiswa(int $id, Pengguna $pengguna): string
    {
        return $this->buatGambarQr('siswa', $id, $pengguna);
    }

    public function arsipQrSiswa(Pengguna $pengguna): string
    {
        return $this->buatArsipQr('siswa', $pengguna);
    }

    public function gambarQrGuru(int $id, Pengguna $pengguna): string
    {
        return $this->buatGambarQr('guru', $id, $pengguna);
    }

    public function arsipQrGuru(Pengguna $pengguna): string
    {
        return $this->buatArsipQr('guru', $pengguna);
    }
}
