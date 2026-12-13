<?php

namespace Tests\Unit;

use App\Rules\Ruc;
use PHPUnit\Framework\TestCase;

class RucTest extends TestCase
{
    public function test_valid_rucs(): void
    {
        $this->assertTrue(Ruc::isValid('20100047218'));
        $this->assertTrue(Ruc::isValid('20131312955'));
        $this->assertTrue(Ruc::isValid('20000000001')); // beta
    }

    public function test_invalid_rucs(): void
    {
        $this->assertFalse(Ruc::isValid('20100047219'));
        $this->assertFalse(Ruc::isValid('30100047218'));
        $this->assertFalse(Ruc::isValid('2010004721'));
    }
}
