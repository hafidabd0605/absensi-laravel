<?php

namespace App\Providers;

use App\Services\AksesService;
use App\Services\PengaturanService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useBootstrapFive();
        View::composer(['tata-letak.aplikasi', 'tata-letak.publik'], function ($view) {
            $settings = app(PengaturanService::class)->ambilPengaturan();
            if ($settings) {
                config(['adminlte.logo' => e($settings->school_name)]);
                if ($settings->logo) {
                    config(['adminlte.logo_img' => asset('storage/'.$settings->logo)]);
                }
            }
        });
        Gate::before(fn ($user, $ability) => AksesService::boleh($user, $ability) ? true : null);
    }
}
