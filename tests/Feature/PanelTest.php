<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Plan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    private function panelToken(string $email = 'peru.dev3@gmail.com'): string
    {
        $user = User::firstOrCreate(['email' => $email], ['name' => 'Test User', 'password' => 'secret123']);
        return $user->createToken('panel', ['panel'])->plainTextToken;
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Intruso', 'email' => 'intruso@test.pe',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertNotFound();
    }

    public function test_only_superadmin_can_manage_panel_users(): void
    {
        $admin = $this->panelToken();
        $this->withToken($admin)->getJson('/api/admin/users')->assertOk();
        $plan = Plan::create(['name' => 'Inicial', 'slug' => 'inicial', 'monthly_documents_limit' => 100, 'price' => 29, 'currency' => 'PEN', 'active' => true]);
        $this->withToken($admin)->postJson('/api/admin/users', [
            'name' => 'Operador', 'email' => 'operador@test.pe', 'plan_id' => $plan->id,
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertCreated()->assertJsonPath('data.email', 'operador@test.pe');

        $regular = $this->panelToken('operador@test.pe');
        $this->withToken($regular)->getJson('/api/admin/users')->assertForbidden();
        $this->withToken($regular)->postJson('/api/admin/users', [
            'name' => 'Otro', 'email' => 'otro@test.pe',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertForbidden();
    }

    public function test_catalogs_are_public(): void
    {
        $this->getJson('/api/catalogs/igv_affectation_types')->assertOk()->assertJsonPath('data.0.codigo', '10');
    }
}
