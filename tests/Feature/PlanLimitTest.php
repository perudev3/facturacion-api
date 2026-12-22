<?php

namespace Tests\Feature;

use App\Exceptions\BillingException;
use App\Models\Company;
use App\Models\Plan;
use App\Models\User;
use App\Services\Billing\PlanUsageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlanLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_monthly_document_limit_is_shared_by_all_companies_of_a_user(): void
    {
        $user = User::factory()->create();
        $plan = Plan::create([
            'name' => 'Inicial',
            'slug' => 'inicial',
            'monthly_documents_limit' => 1,
            'monthly_despatches_limit' => null,
            'price' => 29,
            'currency' => 'PEN',
            'active' => true,
        ]);
        $user->update(['plan_id' => $plan->id]);

        $company = new Company([
            'ruc' => '20123456789',
            'razon_social' => 'EMPRESA TEST S.A.C.',
            'ubigeo' => '150101',
            'departamento' => 'LIMA',
            'provincia' => 'LIMA',
            'distrito' => 'LIMA',
            'direccion' => 'AV. TEST 123',
            'environment' => 'beta',
            'active' => true,
        ]);
        $company->user()->associate($user);
        $company->save();

        $service = app(PlanUsageService::class);

        DB::transaction(fn () => $service->consumeDocument($company));

        try {
            DB::transaction(fn () => $service->consumeDocument($company));
            $this->fail('La segunda emisión debió superar el límite del plan.');
        } catch (BillingException $exception) {
            $this->assertSame(429, $exception->status());
            $this->assertSame('PLAN_LIMIT_REACHED', $exception->context()['code']);
            $this->assertSame(1, $exception->context()['used']);
        }

        $this->assertDatabaseHas('plan_usages', [
            'user_id' => $user->id,
            'documents_count' => 1,
        ]);
    }

    public function test_unassigned_legacy_user_is_not_blocked(): void
    {
        $user = User::factory()->create();
        $company = new Company([
            'ruc' => '20123456789',
            'razon_social' => 'EMPRESA TEST S.A.C.',
            'ubigeo' => '150101',
            'departamento' => 'LIMA',
            'provincia' => 'LIMA',
            'distrito' => 'LIMA',
            'direccion' => 'AV. TEST 123',
            'environment' => 'beta',
            'active' => true,
        ]);
        $company->user()->associate($user);
        $company->save();

        DB::transaction(fn () => app(PlanUsageService::class)->consumeDocument($company));

        $this->assertDatabaseCount('plan_usages', 0);
    }
}
