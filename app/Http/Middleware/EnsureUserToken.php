<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Rutas de administración: el token debe pertenecer a un usuario del panel. */
class EnsureUserToken
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() instanceof User) {
            return response()->json([
                'success' => false,
                'message' => 'Este endpoint requiere un token de usuario (POST /api/auth/login).',
            ], 403);
        }

        return $next($request);
    }
}
