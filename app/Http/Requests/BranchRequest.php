<?php

namespace App\Http\Requests;

class BranchRequest extends ApiRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'code' => [$required, 'digits:4'],
            'name' => [$required, 'string', 'max:255'],
            'ubigeo' => [$required, 'digits:6'],
            'departamento' => [$required, 'string', 'max:60'],
            'provincia' => [$required, 'string', 'max:60'],
            'distrito' => [$required, 'string', 'max:60'],
            'urbanizacion' => ['nullable', 'string', 'max:100'],
            'direccion' => [$required, 'string', 'max:255'],
        ];
    }
}
