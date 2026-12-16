<?php

namespace App\Http\Controllers;

use App\Services\AuditService;

class AuditController extends Controller
{
    public function __construct(private AuditService $service) {}

    public function daftarAudit()
    {
        return view('audit', ['rows' => $this->service->daftarAudit()]);
    }
}
