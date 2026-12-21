<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    public function test_public_landing_is_available_without_authentication(): void
    {
        $this->get('/landing')
            ->assertOk()
            ->assertSee('FISCORA')
            ->assertSee('Facturar no debería ser')
            ->assertSee('/panel', false);
    }
}
