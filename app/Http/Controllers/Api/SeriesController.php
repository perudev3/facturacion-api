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

        abort_unless($company->branches()->whereKey($data['branch_id'])->exists(), 422, 'El establecimiento no pertenece a la empresa.');
        abort_if($company->series()->where('document_type', $data['document_type'])->where('serie', $data['serie'])->exists(), 422, 'La serie ya existe para ese tipo de comprobante.');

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

        $data = $request->safe()->only(['active', 'correlativo']);

        if (isset($data['correlativo']) && $data['correlativo'] < $series->correlativo) {
            abort(422, 'No puedes retroceder el correlativo: generaría números duplicados.');
        }

        $series->update($data);

        return $this->ok($series, 'Serie actualizada.');
    }
}
