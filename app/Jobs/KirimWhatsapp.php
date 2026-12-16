<?php

namespace App\Jobs;

use App\Services\WhatsappService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class KirimWhatsapp implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $nomor, public string $pesan) {}

    public function backoff(): array
    {
        return [30, 120, 300];
    }

    public function handle(WhatsappService $service): void
    {
        $service->kirimPesan($this->nomor, $this->pesan);
    }
}
