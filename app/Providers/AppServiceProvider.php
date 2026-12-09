<?php

namespace App\Providers;

use App\Services\Ai\AiManager;
use App\Services\Sql\SqlValidator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiManager::class);
        $this->app->singleton(SqlValidator::class, fn () => new SqlValidator(
            null,
            (int) config('querybi.sql.max_length'),
            (int) config('querybi.sql.max_rows'),
        ));
    }

    public function boot(): void
    {
        Paginator::useTailwind();

        // Detrás del proxy de Railway: todos los enlaces, formularios y redirecciones deben ser https://
        // (si salieran como http:// el navegador perdería la cookie de sesión y daría error 419).
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        } elseif (config('app.url')) {
            // Local (http://localhost:PUERTO): las redirecciones conservan el puerto de APP_URL.
            URL::forceRootUrl((string) config('app.url'));
        }
    }
}
