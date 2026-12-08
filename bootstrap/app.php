
<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Confiar en las cabeceras del proxy de Railway.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR |
                     Request::HEADER_X_FORWARDED_HOST |
                     Request::HEADER_X_FORWARDED_PORT |
                     Request::HEADER_X_FORWARDED_PROTO
        );

        $middleware->alias([
            'role' => EnsureRole::class,
            'api.token' => ApiTokenAuth::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // 419 (token CSRF / sesión vencida): en vez de la pantalla de error, se vuelve al formulario con un aviso.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }
            $message = 'Su sesión expiró o el formulario caducó. Inténtelo de nuevo.';
            if ($request->is('api/*') || $request->is('ajax/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            return redirect()->back(fallback: route('login'))
                ->withInput($request->except(['password', 'password_confirmation', '_token']))
                ->withErrors(['session' => $message]);
        });

        // Las rutas /api/* y las peticiones AJAX siempre responden JSON.
        $exceptions->shouldRenderJsonWhen(fn (Request $request, Throwable $e) =>
            $request->is('api/*') ||
            $request->is('ajax/*') ||
            $request->expectsJson()
        );
    })->create();
