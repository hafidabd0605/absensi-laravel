<?php

namespace App\Http\Controllers;

use App\Services\QrService;
use Illuminate\Http\Request;

class QrController extends Controller
{
    public function __construct(private QrService $service) {}

    public function daftarQr(Request $request)
    {
        $data = $request->validate(['type' => 'nullable|in:siswa,guru', 'id_kelas' => 'nullable|integer']);

        return view('qr.daftar', $this->service->daftarQr($data, $request->user()));
    }

    private function responsGambar(Request $request, string $png, string $type, int $id)
    {
        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline') . '; filename="qr-' . $type . '-' . $id . '.png"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function tampilkanQrSiswa(Request $request, int $id)
    {
        $request->validate(['download' => 'nullable|boolean']);

        return $this->responsGambar($request, $this->service->gambarQrSiswa($id, $request->user()), 'siswa', $id);
    }

    public function unduhArsipQrSiswa(Request $request)
    {
        return response()->download($this->service->arsipQrSiswa($request->user()), 'qr-siswa.zip')->deleteFileAfterSend(true);
    }

    public function tampilkanQrGuru(Request $request, int $id)
    {
        $request->validate(['download' => 'nullable|boolean']);

        return $this->responsGambar($request, $this->service->gambarQrGuru($id, $request->user()), 'guru', $id);
    }

    public function unduhArsipQrGuru(Request $request)
    {
        return response()->download($this->service->arsipQrGuru($request->user()), 'qr-guru.zip')->deleteFileAfterSend(true);
    }

    public function cetak(
        string $type,
        Request $request,
        QrService $qrService
    ) {
        abort_unless(in_array($type, ['siswa', 'guru']), 404);

        $idKelas = $request->input('id_kelas');

        if ($type === 'siswa') {
            abort_if(empty($idKelas), 400, 'Silakan pilih kelas terlebih dahulu.');
        }

        $people = $qrService->daftarQrCetak($type, $idKelas);

        return view('qr.cetak', compact('people', 'type'));
    }
}
