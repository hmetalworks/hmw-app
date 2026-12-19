<?php

namespace Tests\Feature;

use Tests\TestCase;

class StartpaginaTest extends TestCase
{
    public function test_startpagina_laadt_en_toont_de_appnaam(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('HMW app');
        $response->assertSee('De app draait');
    }

    public function test_app_staat_op_nederlands_en_amsterdamse_tijd(): void
    {
        $this->assertSame('nl', app()->getLocale());
        $this->assertSame('Europe/Amsterdam', config('app.timezone'));
    }
}
