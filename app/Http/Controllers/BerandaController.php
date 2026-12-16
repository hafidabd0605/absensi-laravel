<?php

namespace App\Http\Controllers;

use App\Services\BerandaService;
use Illuminate\Http\Request;

class BerandaController extends Controller
{
    public function __construct(private BerandaService $service) {}

    public function berandaAdmin(Request $request)
    {
        return view('beranda', $this->service->ringkasan($request->user()));
    }

    public function berandaGuru(Request $request)
    {
        return view('beranda', $this->service->ringkasan($request->user()));
    }
}
