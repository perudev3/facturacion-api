<?php

namespace App\Http\Middleware;

use App\Models\Company;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rutas de emisión: el token Bearer debe pertenecer a una empresa activa.
 * La empresa autenticada queda disponible con $request->user().
 */
class EnsureCompanyToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $company = $request->user();

        if (! $company instanceof Company) {
            return response()->json([
                'success' => false,
                'message' => 'Este endpoint requiere un token de empresa (créalo en POST /api/companies/{id}/tokens).',
            ], 403);
        }

        if (! $company->active) {
            return response()->json(['success' => false, 'message' => 'La empresa está desactivada.'], 403);
        }

        return $next($request);
    }
}
