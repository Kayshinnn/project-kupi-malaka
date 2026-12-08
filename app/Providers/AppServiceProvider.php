<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Hanya load .env.production jika environment aplikasi adalah production
        if (app()->environment('production') && file_exists(base_path('.env.production'))) {
            try {
                \Dotenv\Dotenv::createImmutable(base_path(), '.env.production')->safeLoad();
            } catch (\Throwable $e) {
                // Silently continue
            }
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Paksa HTTPS di production agar asset (CSS/JS/gambar) tidak diblokir sebagai Mixed Content
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
