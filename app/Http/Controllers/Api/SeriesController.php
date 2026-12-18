<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SeriesRequest;
use App\Models\Company;
use App\Models\Series;
use Illuminate\Http\Request;

class SeriesController extends Controller
{
    public function index(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        return $this->ok($company->series()->with('branch:id,code,name')->orderBy('document_type')->orderBy('serie')->get());
    }

    public function store(SeriesRequest $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        $data = $request->validated();
        $data['serie'] = strtoupper($data['serie']);
        $data['source_alias'] = isset($data['source_alias']) && trim($data['source_alias']) !== ''
            ? strtoupper(trim($data['source_alias']))
            : null;

        abort_unless($company->branches()->whereKey($data['branch_id'])->exists(), 422, 'El establecimiento no pertenece a la empresa.');
        $sameType = $company->series()->where('document_type', $data['document_type']);
        abort_if((clone $sameType)->where(function ($query) use ($data) {
            $query->where('serie', $data['serie']);
            if ($data['source_alias']) $query->orWhere('source_alias', $data['serie']);
        })->exists(), 422, 'La serie SUNAT ya está registrada como serie o alias para ese tipo de comprobante.');
        if ($data['source_alias']) {
            abort_if($data['source_alias'] === $data['serie'], 422, 'La serie de origen debe ser distinta de la serie SUNAT.');
            abort_if((clone $sameType)->where(function ($query) use ($data) {
                $query->where('serie', $data['source_alias'])->orWhere('source_alias', $data['source_alias']);
            })->exists(), 422, 'La serie de origen ya está registrada para ese tipo de comprobante.');
        }

        $expected = ['01' => 'F', '03' => 'B', '09' => 'T'][$data['document_type']] ?? null;
        abort_if($expected && ! str_starts_with($data['serie'], $expected), 422, "La serie para el tipo {$data['document_type']} debe empezar con {$expected}.");
        abort_if(in_array($data['document_type'], ['07', '08']) && ! preg_match('/^[FB]/', $data['serie']), 422, 'Las series de notas deben empezar con F (afectan facturas) o B (afectan boletas).');

        // correlativo = último número ya emitido (útil al migrar desde otro sistema)
        $series = $company->series()->create($data + ['correlativo' => 0]);

        return $this->ok($series, 'Serie registrada.', 201);
    }

    public function update(SeriesRequest $request, Company $company, Series $series)
    {
        CompanyController::authorizeCompany($request, $company);
        abort_unless($series->company_id === $company->id, 404);

        $data = $request->safe()->only(['active', 'correlativo', 'source_alias']);

        if (isset($data['correlativo']) && $data['correlativo'] < $series->correlativo) {
            abort(422, 'No puedes retroceder el correlativo: generaría números duplicados.');
        }

        if (array_key_exists('source_alias', $data)) {
            $alias = $data['source_alias'] !== null && trim($data['source_alias']) !== ''
                ? strtoupper(trim($data['source_alias']))
                : null;

            if ($alias !== null) {
                abort_if($alias === strtoupper($series->serie), 422, 'La serie de origen debe ser distinta de la serie SUNAT.');

                $collision = $company->series()
                    ->where('document_type', $series->document_type)
                    ->where('id', '!=', $series->id)
                    ->where(function ($query) use ($alias) {
                        $query->where('serie', $alias)->orWhere('source_alias', $alias);
                    })
                    ->exists();

                abort_if($collision, 422, 'La serie de origen ya está registrada como serie o alias para ese tipo de comprobante.');
            }

            $data['source_alias'] = $alias;
        }

        $series->update($data);

        return $this->ok($series, 'Serie actualizada.');
    }
}
