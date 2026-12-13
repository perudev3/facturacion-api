<?php

namespace App\Http\Requests;

use App\Rules\Ruc;
use Illuminate\Validation\Rule;

class CompanyRequest extends ApiRequest
{
    public function rules(): array
    {
        $companyId = $this->route('company')?->id;
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'ruc' => [$required, 'digits:11', new Ruc, Rule::unique('companies', 'ruc')->ignore($companyId)],
            'razon_social' => [$required, 'string', 'max:255'],
            'nombre_comercial' => ['nullable', 'string', 'max:255'],
            'ubigeo' => [$required, 'digits:6'],
            'departamento' => [$required, 'string', 'max:60'],
            'provincia' => [$required, 'string', 'max:60'],
            'distrito' => [$required, 'string', 'max:60'],
            'urbanizacion' => ['nullable', 'string', 'max:100'],
            'direccion' => [$required, 'string', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'environment' => ['sometimes', 'in:beta,production'],
            'sol_user' => ['nullable', 'string', 'max:30'],
            'sol_pass' => ['nullable', 'string', 'max:100'],
            'gre_client_id' => ['nullable', 'string', 'max:255'],
            'gre_client_secret' => ['nullable', 'string', 'max:255'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
