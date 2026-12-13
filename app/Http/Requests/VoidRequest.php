<?php

namespace App\Http\Requests;

class VoidRequest extends ApiRequest
{
    public function rules(): array
    {
        return [
            'documentos' => ['required', 'array', 'min:1', 'max:500'],
            'documentos.*.id' => ['required', 'uuid'],
            'documentos.*.motivo' => ['required', 'string', 'min:3', 'max:100'],
        ];
    }
}
