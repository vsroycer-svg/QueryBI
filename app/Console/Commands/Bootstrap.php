<?php

namespace App\Console\Commands;

use App\Models\DataSource;
use App\Models\User;
use App\Services\Demo\DemoDatabase;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

/**
 * Preparación inicial IDEMPOTENTE (se ejecuta en cada arranque del contenedor, p. ej. en Railway):
 *  - crea el administrador y el analista de demostración SOLO si no existen (no pisa contraseñas cambiadas);
 *  - crea el usuario de solo lectura de la base de ejemplo y carga ventas_demo si todavía no existe;
 *  - da acceso a la fuente demo a todos los analistas (incluidos los que se registraron solos).
 */
class Bootstrap extends Command
{
    protected $signature = 'querybi:bootstrap {--reinstall-demo : Vuelve a crear las tablas de ventas_demo aunque ya existan}';

    protected $description = 'Crea las cuentas iniciales y la base de ejemplo si faltan (seguro de repetir)';

    public function handle(DemoDatabase $demo): int
    {
        $seed = config('querybi.seed');

        $admin = User::firstOrCreate(
            ['email' => $seed['admin_email']],
            ['name' => 'Administrador', 'password' => Hash::make($seed['admin_password']), 'role' => User::ROLE_ADMIN, 'is_active' => true]
        );
        $analyst = User::firstOrCreate(
            ['email' => $seed['analyst_email']],
            ['name' => 'Analista Demo', 'password' => Hash::make($seed['analyst_password']), 'role' => User::ROLE_ANALYST, 'is_active' => true]
        );
        $this->info('✔ Cuentas iniciales verificadas ('.$admin->email.', '.$analyst->email.').');

        if (! $seed['install_demo']) {
            $this->line('INSTALL_DEMO=false: se omite la base de ejemplo.');

            return self::SUCCESS;
        }

        if (! $demo->ensureReadonlyUser()) {
            $this->warn('⚠ No se pudo crear/actualizar el usuario de solo lectura de la base de ejemplo (¿privilegios?). Se continúa.');
        } else {
            $this->info('✔ Usuario de solo lectura de ventas_demo listo.');
        }

        $existing = DataSource::where('is_demo', true)->first();
        if (! $existing || $this->option('reinstall-demo')) {
            $this->line('Cargando la base de datos de ejemplo (puede tardar unos segundos)...');
            foreach ($demo->install() as $table => $n) {
                $this->line("  {$table}: {$n} filas");
            }
        }

        // Re-registrar es seguro: actualiza credenciales y sincroniza el esquema.
        $source = $demo->registerSource($admin);
        $demo->createDemoExperiment($source, $admin);

        foreach (User::where('role', User::ROLE_ANALYST)->get() as $u) {
            $u->dataSources()->syncWithoutDetaching([$source->id]);
        }
        $this->info("✔ Fuente demo registrada: {$source->name}.");

        return self::SUCCESS;
    }
}
