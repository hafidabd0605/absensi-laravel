<?php

namespace App\Http\Middleware;

use App\Services\AksesService;
use Closure;
use Illuminate\Http\Request;

class PeriksaAkses
{
    public function handle(Request $request, Closure $next, string $permission)
    {
        abort_unless(AksesService::boleh($request->user(), $permission), 403);

        return $next($request);
    }
}
