<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use App\Services\Sunat\CertificateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Flujo completo sin salir a SUNAT (SUNAT_SEND_MODE=none en phpunit.xml):
 * se generan y firman XML reales con Greenter y un certificado autofirmado.
 */
class BillingFlowTest extends TestCase
{
    use RefreshDatabase;

    private Company $company;

    private string $token;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $user = User::factory()->create();

        $this->company = new Company([
            'ruc' => '20000000001',
            'razon_social' => 'EMPRESA TEST S.A.C.',
            'ubigeo' => '150101',
            'departamento' => 'LIMA',
            'provincia' => 'LIMA',
            'distrito' => 'LIMA',
            'direccion' => 'AV. TEST 123',
            'environment' => 'beta',
            'active' => true,
        ]);
        $this->company->user()->associate($user);
        $this->company->save();

        $branch = $this->company->branches()->create([
            'code' => '0000', 'name' => 'PRINCIPAL', 'ubigeo' => '150101',
            'departamento' => 'LIMA', 'provincia' => 'LIMA', 'distrito' => 'LIMA', 'direccion' => 'AV. TEST 123',
        ]);

        foreach ([['01', 'F001'], ['03', 'B001'], ['07', 'FC01']] as [$type, $serie]) {
            $this->company->series()->create(['branch_id' => $branch->id, 'document_type' => $type, 'serie' => $serie]);
        }

        $certs = app(CertificateService::class);
        $certs->store($this->company, $certs->selfSigned($this->company), null, 'pem');

        $this->token = $this->company->createToken('test', ['billing'])->plainTextToken;
    }

    private function invoicePayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'serie' => 'F001',
            'cliente' => ['tipo_doc' => '6', 'num_doc' => '20100047218', 'razon_social' => 'BANCO DE CREDITO DEL PERU'],
            'items' => [
                ['codigo' => 'P001', 'descripcion' => 'Laptop', 'cantidad' => 2, 'precio_unitario' => 59],
            ],
        ], $overrides);
    }

    public function test_issues_and_signs_an_invoice(): void
    {
        $res = $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload());

        $res->assertCreated()
            ->assertJsonPath('data.numero', 'F001-1')
            ->assertJsonPath('data.totales.op_gravadas', 100.0)
            ->assertJsonPath('data.totales.igv', 18.0)
            ->assertJsonPath('data.totales.total', 118.0)
            ->assertJsonPath('data.estado', 'registered')
            ->assertJsonPath('data.leyendas.0.value', 'CIENTO DIECIOCHO CON 00/100 SOLES');

        $this->assertNotEmpty($res->json('data.hash'));

        $xml = $this->withToken($this->token)->get($res->json('data.enlaces.xml'));
        $xml->assertOk();
        $this->assertStringContainsString('<cbc:ID>F001-1</cbc:ID>', $xml->getContent());
        $this->assertStringContainsString('DigestValue', $xml->getContent());
    }

    public function test_correlative_increments(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload())->assertCreated();
        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload())
            ->assertJsonPath('data.numero', 'F001-2');
    }

    public function test_invoice_requires_ruc_client(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload([
            'cliente' => ['tipo_doc' => '1', 'num_doc' => '12345678', 'razon_social' => 'JUAN'],
        ]))->assertStatus(422);
    }

    public function test_anonymous_boleta_under_700(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/receipts', [
            'serie' => 'B001',
            'items' => [['descripcion' => 'Gaseosa', 'cantidad' => 3, 'precio_unitario' => 3.5, 'unidad' => 'NIU']],
        ])->assertCreated()
            ->assertJsonPath('data.cliente.razon_social', 'CLIENTES VARIOS')
            ->assertJsonPath('data.totales.total', 10.5);
    }

    public function test_credit_installments_must_match_total(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload([
            'forma_pago' => ['tipo' => 'Credito', 'cuotas' => [['monto' => 50, 'fecha_pago' => now()->addDays(30)->toDateString()]]],
        ]))->assertStatus(422);

        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload([
            'forma_pago' => ['tipo' => 'Credito', 'cuotas' => [
                ['monto' => 59, 'fecha_pago' => now()->addDays(30)->toDateString()],
                ['monto' => 59, 'fecha_pago' => now()->addDays(60)->toDateString()],
            ]],
        ]))->assertCreated()->assertJsonPath('data.forma_pago.tipo', 'Credito');
    }

    public function test_credit_note_references_invoice(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload())->assertCreated();

        $this->withToken($this->token)->postJson('/api/v1/credit-notes', [
            'serie' => 'FC01',
            'documento_afectado' => ['tipo' => '01', 'numero' => 'F001-1'],
            'motivo' => ['codigo' => '07', 'descripcion' => 'DEVOLUCION DE 1 UNIDAD'],
            'cliente' => ['tipo_doc' => '6', 'num_doc' => '20100047218', 'razon_social' => 'BANCO DE CREDITO DEL PERU'],
            'items' => [['descripcion' => 'Laptop', 'cantidad' => 1, 'precio_unitario' => 59]],
        ])->assertCreated()
            ->assertJsonPath('data.numero', 'FC01-1')
            ->assertJsonPath('data.documento_afectado.numero', 'F001-1');
    }

    public function test_validation_errors_are_json(): void
    {
        $this->withToken($this->token)->postJson('/api/v1/invoices', ['serie' => 'F001'])
            ->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors' => ['items']]);
    }

    public function test_user_token_cannot_issue_documents(): void
    {
        $userToken = $this->company->user->createToken('panel', ['panel'])->plainTextToken;

        $this->withToken($userToken)->postJson('/api/v1/invoices', $this->invoicePayload())->assertForbidden();
    }

    public function test_companies_are_isolated(): void
    {
        $doc = $this->withToken($this->token)->postJson('/api/v1/invoices', $this->invoicePayload())->json('data.id');

        $other = new Company([
            'ruc' => '20131312955', 'razon_social' => 'OTRA', 'ubigeo' => '150101', 'departamento' => 'LIMA',
            'provincia' => 'LIMA', 'distrito' => 'LIMA', 'direccion' => 'X', 'environment' => 'beta', 'active' => true,
        ]);
        $other->user()->associate($this->company->user);
        $other->save();

        $this->app['auth']->forgetGuards(); // el guard cachea el usuario entre peticiones del test

        $this->withToken($other->createToken('x', ['billing'])->plainTextToken)
            ->getJson("/api/v1/documents/{$doc}")
            ->assertNotFound();
    }
}
