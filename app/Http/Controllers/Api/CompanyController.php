<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Administración de empresas emisoras (panel). Cada usuario solo ve las suyas.
 */
class CompanyController extends Controller
{
    public function index(Request $request)
    {
        return $this->ok($request->user()->companies()->withCount('documents')->get()->map(fn (Company $c) => $this->present($c)));
    }

    public function store(CompanyRequest $request)
    {
        $company = DB::transaction(function () use ($request) {
            $data = $request->validated() + ['environment' => 'beta', 'active' => true];
            $company = new Company($data);
            $company->user()->associate($request->user());
            $company->save();

            // Establecimiento principal = domicilio fiscal (código 0000)
            $company->branches()->create([
                'code' => '0000',
                'name' => 'PRINCIPAL',
                'ubigeo' => $data['ubigeo'],
                'departamento' => $data['departamento'],
                'provincia' => $data['provincia'],
                'distrito' => $data['distrito'],
                'urbanizacion' => $data['urbanizacion'] ?? null,
                'direccion' => $data['direccion'],
            ]);

            return $company;
        });

        return $this->ok($this->present($company), 'Empresa registrada. Sube el certificado digital y registra tus series.', 201);
    }

    public function show(Request $request, Company $company)
    {
        $this->authorizeCompany($request, $company);

        return $this->ok($this->present($company->load(['branches', 'series'])));
    }

    public function update(CompanyRequest $request, Company $company)
    {
        $this->authorizeCompany($request, $company);

        $company->update(array_filter($request->validated(), fn ($v) => $v !== null));

        return $this->ok($this->present($company), 'Empresa actualizada.');
    }

    public function destroy(Request $request, Company $company)
    {
        $this->authorizeCompany($request, $company);

        $company->tokens()->delete();
        $company->delete();

        return $this->ok(null, 'Empresa eliminada.');
    }

    public function uploadLogo(Request $request, Company $company)
    {
        $this->authorizeCompany($request, $company);

        $request->validate(['logo' => ['required', 'image', 'mimes:png,jpg,jpeg', 'max:1024']]);

        if ($company->logo_path) {
            Storage::disk('local')->delete($company->logo_path);
        }

        $company->forceFill([
            'logo_path' => $request->file('logo')->store("sunat/{$company->ruc}/logo", 'local'),
        ])->save();

        return $this->ok(null, 'Logo actualizado.');
    }

    private function present(Company $company): array
    {
        return [
            'id' => $company->id,
            'ruc' => $company->ruc,
            'razon_social' => $company->razon_social,
            'nombre_comercial' => $company->nombre_comercial,
            'direccion' => $company->direccion,
            'ubigeo' => $company->ubigeo,
            'departamento' => $company->departamento,
            'provincia' => $company->provincia,
            'distrito' => $company->distrito,
            'telefono' => $company->telefono,
            'email' => $company->email,
            'environment' => $company->environment->value,
            'sol_user' => $company->sol_user,
            'sol_configurado' => (bool) $company->sol_pass,
            'certificado' => [
                'cargado' => $company->hasCertificate(),
                'vence' => $company->certificate_expires_at?->toDateString(),
            ],
            'gre_configurado' => (bool) $company->gre_client_id,
            'active' => $company->active,
            'documents_count' => $company->documents_count ?? null,
            'branches' => $company->relationLoaded('branches') ? $company->branches : null,
            'series' => $company->relationLoaded('series') ? $company->series : null,
        ];
    }

    public static function authorizeCompany(Request $request, Company $company): void
    {
        abort_unless($company->user_id === $request->user()->id, 404);
    }
}
