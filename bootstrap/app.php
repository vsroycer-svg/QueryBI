
<?php

use App\Http\Middleware\ApiTokenAuth;
use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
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

            // Ya no se oculta: queda escrito en los logs de Railway con los datos que explican la causa.
            Log::warning('CSRF 419', [
                'metodo' => $request->method(),
                'ruta' => $request->path(),
                'llego_cookie_sesion' => $request->hasCookie(config('session.cookie')),
                'https_detectado' => $request->isSecure(),
                'host' => $request->getHost(),
                'origin' => $request->headers->get('origin'),
                'referer' => $request->headers->get('referer'),
            ]);

            if ($request->is('api/*') || $request->is('ajax/*') || $request->expectsJson()) {
                return response()->json(['message' => $message], 419);
            }

            // Login y registro: se vuelve al formulario con el aviso en la URL (?aviso=sesion), porque
            // si la sesión no se está guardando, un mensaje "flash" en sesión se perdería y no se vería nada.
            if ($request->is('login', 'registro')) {
                return redirect()->to(route($request->is('login') ? 'login' : 'register').'?aviso=sesion')
                    ->withInput($request->except(['password', 'password_confirmation', '_token']))
                    ->withErrors(['session' => $message]);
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
