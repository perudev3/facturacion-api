<?php

namespace Tests\Unit;

use App\Services\Billing\TaxCalculator;
use PHPUnit\Framework\TestCase;

class TaxCalculatorTest extends TestCase
{
    private TaxCalculator $calc;

    protected function setUp(): void
    {
        $this->calc = new TaxCalculator(18, 0.50);
    }

    public function test_price_with_igv_is_split_into_value_and_tax(): void
    {
        $item = $this->calc->item(['descripcion' => 'X', 'cantidad' => 2, 'precio_unitario' => 59]);

        $this->assertSame(50.0, $item['unit_value']);
        $this->assertSame(100.0, $item['sale_value']);
        $this->assertSame(18.0, $item['igv']);
        $this->assertSame(118.0, $item['total']);
    }

    public function test_rounding_keeps_total_equal_to_price_times_quantity(): void
    {
        $item = $this->calc->item(['descripcion' => 'X', 'cantidad' => 3, 'precio_unitario' => 10]);

        $this->assertSame(25.42, $item['sale_value']);
        $this->assertSame(4.58, $item['igv']);
        $this->assertSame(30.0, $item['total']);
    }

    public function test_free_item_does_not_add_to_total(): void
    {
        $r = $this->calc->document([
            ['descripcion' => 'Venta', 'cantidad' => 1, 'precio_unitario' => 118],
            ['descripcion' => 'Regalo', 'cantidad' => 2, 'valor_unitario' => 12, 'tipo_afectacion' => '13'],
        ]);

        $this->assertSame(0.0, $r['items'][1]['unit_value']);
        $this->assertSame(12.0, $r['items'][1]['free_value']);
        $this->assertSame(24.0, $r['totals']['op_gratuitas']);
        $this->assertSame(4.32, $r['totals']['igv_gratuitas']);
        $this->assertSame(118.0, $r['totals']['total']);
    }

    public function test_exonerated_and_icbper(): void
    {
        $r = $this->calc->document([
            ['descripcion' => 'Libro', 'cantidad' => 1, 'valor_unitario' => 50, 'tipo_afectacion' => '20'],
            ['descripcion' => 'Bolsa', 'cantidad' => 2, 'precio_unitario' => 0.10, 'icbper' => true],
        ]);

        $this->assertSame(50.0, $r['totals']['op_exoneradas']);
        $this->assertSame(1.0, $r['totals']['icbper']);
        $this->assertSame(round($r['totals']['sale_value'] + $r['totals']['igv'] + 1, 2), $r['totals']['total']);
    }

    public function test_discount_reduces_taxable_base(): void
    {
        $item = $this->calc->item(['descripcion' => 'X', 'cantidad' => 1, 'valor_unitario' => 100, 'descuento' => 10]);

        $this->assertSame(90.0, $item['base_igv']);
        $this->assertSame(16.2, $item['igv']);
        $this->assertSame(106.2, $item['total']);
    }
}
