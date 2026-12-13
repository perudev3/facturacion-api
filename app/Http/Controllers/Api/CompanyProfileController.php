<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/** Datos de la empresa dueña del token (útil para que el cliente pinte su UI). */
class CompanyProfileController extends Controller
{
    public function show(Request $request)
    {
        $company = $request->user()->load(['branches', 'series' => fn ($q) => $q->where('active', true)]);

        return $this->ok([
            'ruc' => $company->ruc,
            'razon_social' => $company->razon_social,
            'nombre_comercial' => $company->nombre_comercial,
            'direccion' => $company->direccion,
            'environment' => $company->environment->value,
            'certificado_vence' => $company->certificate_expires_at?->toDateString(),
            'establecimientos' => $company->branches->map->only('id', 'code', 'name', 'direccion'),
            'series' => $company->series->map->only('id', 'branch_id', 'document_type', 'serie', 'correlativo'),
        ]);
    }
}
