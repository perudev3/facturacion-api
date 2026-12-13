<?php

namespace App\Http\Requests;

class SeriesRequest extends ApiRequest
{
    public function rules(): array
    {
        $required = $this->isMethod('post') ? 'required' : 'sometimes';

        return [
            'branch_id' => [$required, 'integer'],
            'document_type' => [$required, 'in:01,03,07,08,09'],
            'serie' => [$required, 'string', 'size:4', 'regex:/^[FBT][A-Z0-9]{3}$/'],
            'correlativo' => ['nullable', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'serie.regex' => 'La serie debe tener 4 caracteres y empezar con F (facturas y sus notas), B (boletas y sus notas) o T (guías).',
        ];
    }
}
