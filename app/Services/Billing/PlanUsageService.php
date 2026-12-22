<?php

namespace App\Services\Billing;

use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\PlanUsage;
use App\Models\User;
use Illuminate\Support\Carbon;

class PlanUsageService
{
    /**
     * Reserva una unidad dentro de la misma transacción que crea el documento.
     * El bloqueo de usuario serializa emisiones simultáneas de todos sus RUC.
     */
    public function consumeDocument(Company $company): void
    {
        $user = User::query()->lockForUpdate()->findOrFail($company->user_id);
        $plan = $user->plan;

        // Las cuentas existentes sin plan conservan compatibilidad hasta que se les asigne uno.
        if (! $plan) {
            return;
        }

        if (! $plan->active || ($user->plan_starts_at && $user->plan_starts_at->isFuture()) || ($user->plan_ends_at && $user->plan_ends_at->isPast())) {
            throw new BillingException('El plan de esta cuenta no está activo. Contacta con FISCORA.', [
                'code' => 'PLAN_INACTIVE',
            ], 403);
        }

        $period = Carbon::now()->startOfMonth()->toDateString();
        $usage = PlanUsage::query()->firstOrCreate(
            ['user_id' => $user->id, 'period_start' => $period],
            ['documents_count' => 0, 'despatches_count' => 0],
        );

        $limit = $plan->monthly_documents_limit;
        if ($limit !== null && $usage->documents_count >= $limit) {
            throw new BillingException('Has alcanzado el límite mensual de comprobantes de tu plan.', [
                'code' => 'PLAN_LIMIT_REACHED',
                'limit' => $limit,
                'used' => $usage->documents_count,
                'remaining' => 0,
                'period_start' => $period,
            ], 429);
        }

        $usage->increment('documents_count');
    }

    public function summary(User $user): array
    {
        $period = Carbon::now()->startOfMonth()->toDateString();
        $usage = PlanUsage::query()->firstOrNew(['user_id' => $user->id, 'period_start' => $period]);
        $plan = $user->plan;
        $limit = $plan?->monthly_documents_limit;
        $used = (int) ($usage->documents_count ?? 0);

        return [
            'plan' => $plan ? [
                'id' => $plan->id,
                'name' => $plan->name,
                'slug' => $plan->slug,
                'active' => $plan->active,
                'monthly_documents_limit' => $limit,
                'monthly_despatches_limit' => $plan->monthly_despatches_limit,
            ] : null,
            'period_start' => $period,
            'documents' => [
                'limit' => $limit,
                'used' => $used,
                'remaining' => $limit === null ? null : max(0, $limit - $used),
            ],
            'plan_active' => ! $plan || ($plan->active && (! $user->plan_starts_at || ! $user->plan_starts_at->isFuture()) && (! $user->plan_ends_at || ! $user->plan_ends_at->isPast())),
        ];
    }
}
