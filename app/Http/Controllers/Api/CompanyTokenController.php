<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;

/**
 * Tokens de integración: cada sistema que consume la API (POS, web, app móvil,
 * ERP) usa su propio token de empresa, revocable por separado.
 */
class CompanyTokenController extends Controller
{
    public function index(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        return $this->ok($company->tokens()->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']));
    }

    public function store(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        $token = $company->createToken(
            $data['name'],
            ['billing'],
            isset($data['expires_at']) ? now()->parse($data['expires_at']) : null,
        );

        return $this->ok([
            'id' => $token->accessToken->id,
            'name' => $data['name'],
            'token' => $token->plainTextToken,
        ], 'Token creado. Guárdalo ahora: no se volverá a mostrar.', 201);
    }

    public function destroy(Request $request, Company $company, int $token)
    {
        CompanyController::authorizeCompany($request, $company);

        $company->tokens()->whereKey($token)->delete();

        return $this->ok(null, 'Token revocado.');
    }
}
