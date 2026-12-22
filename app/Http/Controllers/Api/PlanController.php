<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PlanController extends Controller
{
    public function index()
    {
        return $this->ok(Plan::query()->withCount('users')->orderBy('price')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'alpha_dash', 'max:100', 'unique:plans,slug'],
            'description' => ['nullable', 'string', 'max:1000'],
            'monthly_documents_limit' => ['nullable', 'integer', 'min:1'],
            'monthly_despatches_limit' => ['nullable', 'integer', 'min:1'],
            'price' => ['required', 'numeric', 'min:0'],
            'currency' => ['required', 'string', 'size:3'],
            'active' => ['sometimes', 'boolean'],
        ]);

        return $this->ok(Plan::create($data), 'Plan creado correctamente.', 201);
    }

    public function update(Request $request, Plan $plan)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'alpha_dash', 'max:100', Rule::unique('plans', 'slug')->ignore($plan->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'monthly_documents_limit' => ['nullable', 'integer', 'min:1'],
            'monthly_despatches_limit' => ['nullable', 'integer', 'min:1'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'currency' => ['sometimes', 'required', 'string', 'size:3'],
            'active' => ['sometimes', 'boolean'],
        ]);

        $plan->update($data);

        return $this->ok($plan->fresh(), 'Plan actualizado correctamente.');
    }

    public function destroy(Plan $plan)
    {
        abort_if($plan->users()->exists(), 409, 'No puedes eliminar un plan asignado a usuarios. Desactívalo o reasigna sus cuentas.');

        $plan->delete();

        return $this->ok(null, 'Plan eliminado.');
    }

    public function assign(Request $request, User $user)
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:plans,id'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $plan = Plan::findOrFail($data['plan_id']);
        abort_unless($plan->active, 422, 'No se puede asignar un plan inactivo.');

        $user->forceFill([
            'plan_id' => $plan->id,
            'plan_starts_at' => $data['starts_at'] ?? now(),
            'plan_ends_at' => $data['ends_at'] ?? null,
        ])->save();

        return $this->ok([\n            'user' => $user->only('id', 'name', 'email', 'plan_id', 'plan_starts_at', 'plan_ends_at'),\n            'plan' => $plan,\n        ], 'Plan asignado correctamente.');
    }
}
