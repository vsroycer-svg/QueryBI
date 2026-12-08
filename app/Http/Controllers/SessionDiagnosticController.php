<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

/** Diagnóstico temporal: recargue /diagnostico-sesion; "visitas" debe subir 1, 2, 3... si la sesión se conserva. */
class SessionDiagnosticController extends Controller
{
    public function __invoke(Request $request)
    {
        $n = (int) $request->session()->get('diag_n', 0) + 1;
        $request->session()->put('diag_n', $n);

        return response()->json([
            'visitas' => $n,
            'llego_cookie_sesion' => $request->hasCookie(config('session.cookie')),
            'https_detectado' => $request->isSecure(),
            'driver' => config('session.driver'),
            'cookie_secure' => config('session.secure'),
            'app_url' => config('app.url'),
        ]);
    }
}
