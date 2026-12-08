<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Diagnóstico de despliegue: imprime en los logs lo que suele fallar en Railway (419, 500, IA). */
class Doctor extends Command
{
    protected $signature = 'querybi:doctor';

    protected $description = 'Comprueba la configuración de despliegue (APP_KEY, HTTPS, sesiones, base de datos, IA)';

    public function handle(): int
    {
        $problems = 0;
        $ok = fn (string $m) => $this->line("  [OK]   {$m}");
        $bad = function (string $m) use (&$problems) {
            $problems++;
            $this->line("  [FALLA] {$m}");
        };

        $this->line('── QueryBI · diagnóstico de despliegue ─────────────────────');

        // APP_KEY
        $key = (string) config('app.key');
        $raw = str_starts_with($key, 'base64:') ? base64_decode(substr($key, 7), true) : $key;
        ($raw !== false && in_array(strlen((string) $raw), [16, 32], true))
            ? $ok('APP_KEY válida')
            : $bad('APP_KEY ausente o inválida (debe ser "base64:..." de 32 bytes: php artisan key:generate --show)');

        // URL / HTTPS / cookies
        $url = (string) config('app.url');
        str_starts_with($url, 'https://')
            ? $ok("APP_URL = {$url}")
            : $bad("APP_URL = '{$url}' no es https://. En Railway use https://SU-DOMINIO.up.railway.app (si no, 419 y enlaces rotos)");
        $secure = config('session.secure');
        $ok('Cookie de sesión: driver='.config('session.driver').', secure='.var_export($secure, true).', same_site='.config('session.same_site'));
        if (str_starts_with($url, 'https://') && $secure === false) {
            $bad('SESSION_SECURE_COOKIE=false con sitio HTTPS: quite esa variable.');
        }
        if (! str_starts_with($url, 'https://') && $secure === true) {
            $bad('SESSION_SECURE_COOKIE=true pero APP_URL no es https: el navegador descartará la cookie (419).');
        }

        // Base de datos y tablas
        try {
            DB::connection()->getPdo();
            $ok('Base de datos: conexión correcta ('.config('database.connections.mysql.host').')');
            foreach (['users', 'sessions', 'cache', 'data_sources', 'queries'] as $t) {
                Schema::hasTable($t) ? $ok("tabla {$t}") : $bad("falta la tabla {$t} (¿migraciones?)");
            }
            if (Schema::hasTable('users')) {
                $ok('usuarios registrados: '.DB::table('users')->count());
            }
        } catch (\Throwable $e) {
            $bad('Base de datos: '.$e->getMessage());
        }

        // IA
        $driver = (string) config('querybi.ai.driver');
        $aiKey = config("querybi.ai.{$driver}.api_key");
        $aiKey
            ? $ok("IA: driver={$driver}, modelo=".config("querybi.ai.{$driver}.model"))
            : $bad("IA: falta la clave de API del driver '{$driver}' (consultas en lenguaje natural no funcionarán)");

        $this->line($problems === 0 ? '── Todo en orden ────────────────────────────────────────────' : "── {$problems} problema(s) detectado(s) ─────────────────────────────");

        return self::SUCCESS;
    }
}
