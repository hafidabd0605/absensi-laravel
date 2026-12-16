<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class WhatsappService
{
    public function kirimPesan(string $nomor, string $pesan): void
    {
        if (! config('services.fonnte.enabled') || ! config('services.fonnte.token')) {
            return;
        }
        $response = Http::withHeaders(['Authorization' => config('services.fonnte.token')])->timeout(15)->asForm()->post('https://api.fonnte.com/send', ['target' => $nomor, 'message' => $pesan])->throw();
        if (! $response->json('status')) {
            throw new \RuntimeException('Fonnte menolak notifikasi.');
        }
    }
}
