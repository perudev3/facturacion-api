<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSuperAdmin
{
    private const EMAIL = 'peru.dev3@gmail.com';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || strtolower((string) $user->email) !== self::EMAIL) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes permisos para administrar usuarios.',
            ], 403);
        }

        return $next($request);
    }
}
