<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Pengaman production (APP_URL https): walau .env di server masih APP_DEBUG=true,
        // halaman debug & fitur eksekusi Ignition tetap mati, dan cookie session hanya lewat HTTPS.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            config([
                'app.debug'                           => false,
                'ignition.enable_runnable_solutions'  => false,
                'session.secure'                      => true,
            ]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force HTTPS untuk semua URL yang di-generate Laravel (paginator, route(), dll)
        // Tanggal & "x hari yang lalu" dalam Bahasa Indonesia
        \Carbon\Carbon::setLocale('id');

        // Link "Artikel" di navbar & footer hanya tampil jika sudah ada artikel terbit.
        // Cache dihapus oleh ArticleAdminController setiap artikel disimpan/dihapus.
        \Illuminate\Support\Facades\View::composer(['partials.navbar', 'partials.footer'], function ($view) {
            $view->with('hasArticles', \Illuminate\Support\Facades\Cache::remember(
                'site.has_articles',
                600,
                fn () => \App\Models\Article::published()->exists()
            ));
        });

        // Hanya aktif jika APP_URL memakai https (production); di lokal (http) tidak dipaksa
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
            // Semua URL yang dibuat (canonical, sitemap, link) memakai APP_URL,
            // walau halaman dibuka lewat www atau /public/ — satu versi untuk Google.
            URL::forceRootUrl(config('app.url'));
        }
        // \Illuminate\Support\Facades\Schema::defaultStringLength(191);
    }
}
