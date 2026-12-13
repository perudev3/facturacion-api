<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\BranchRequest;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Http\Request;

class BranchController extends Controller
{
    public function index(Request $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        return $this->ok($company->branches()->orderBy('code')->get());
    }

    public function store(BranchRequest $request, Company $company)
    {
        CompanyController::authorizeCompany($request, $company);

        abort_if($company->branches()->where('code', $request->input('code'))->exists(), 422, 'Ya existe un establecimiento con ese código.');

        return $this->ok($company->branches()->create($request->validated()), 'Establecimiento registrado.', 201);
    }

    public function update(BranchRequest $request, Company $company, Branch $branch)
    {
        CompanyController::authorizeCompany($request, $company);
        abort_unless($branch->company_id === $company->id, 404);

        $branch->update($request->validated());

        return $this->ok($branch, 'Establecimiento actualizado.');
    }

    public function destroy(Request $request, Company $company, Branch $branch)
    {
        CompanyController::authorizeCompany($request, $company);
        abort_unless($branch->company_id === $company->id, 404);
        abort_if($company->documents()->where('branch_id', $branch->id)->exists(), 422, 'El establecimiento tiene comprobantes emitidos; no puede eliminarse.');

        $branch->delete();

        return $this->ok(null, 'Establecimiento eliminado.');
    }
}
