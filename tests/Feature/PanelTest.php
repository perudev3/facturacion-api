<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_create_company_series_and_token(): void
    {
        $token = $this->postJson('/api/auth/register', [
            'name' => 'Samuel', 'email' => 'samuel@test.pe', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertCreated()->json('data.token');

        $company = $this->withToken($token)->postJson('/api/companies', [
            'ruc' => '20100047218', 'razon_social' => 'MI EMPRESA SAC', 'ubigeo' => '200101',
            'departamento' => 'PIURA', 'provincia' => 'PIURA', 'distrito' => 'PIURA', 'direccion' => 'AV. GRAU 1',
        ])->assertCreated()->json('data');

        $branchId = $this->withToken($token)->getJson("/api/companies/{$company['id']}/branches")->json('data.0.id');

        $this->withToken($token)->postJson("/api/companies/{$company['id']}/series", [
            'branch_id' => $branchId, 'document_type' => '01', 'serie' => 'F001',
        ])->assertCreated();

        $this->withToken($token)->postJson("/api/companies/{$company['id']}/series", [
            'branch_id' => $branchId, 'document_type' => '01', 'serie' => 'B001',
        ])->assertStatus(422);

        $this->withToken($token)->postJson("/api/companies/{$company['id']}/tokens", ['name' => 'POS Caja 1'])
            ->assertCreated()->assertJsonStructure(['data' => ['token']]);
    }

    public function test_invalid_ruc_is_rejected(): void
    {
        $token = $this->postJson('/api/auth/register', [
            'name' => 'A', 'email' => 'a@test.pe', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->json('data.token');

        $this->withToken($token)->postJson('/api/companies', [
            'ruc' => '20100047219', 'razon_social' => 'X', 'ubigeo' => '200101',
            'departamento' => 'PIURA', 'provincia' => 'PIURA', 'distrito' => 'PIURA', 'direccion' => 'X',
        ])->assertStatus(422)->assertJsonValidationErrors('ruc');
    }

    public function test_catalogs_are_public(): void
    {
        $this->getJson('/api/catalogs/igv_affectation_types')->assertOk()->assertJsonPath('data.0.codigo', '10');
    }
}
