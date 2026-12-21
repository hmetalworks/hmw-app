<?php

namespace Tests\Feature;

use Tests\TestCase;

class StatusTest extends TestCase
{
    public function test_statuspagina_meldt_dat_de_app_draait(): void
    {
        $this->get('/status')->assertOk()->assertSee('De app draait');
    }

    public function test_app_staat_op_nederlands_en_amsterdamse_tijd(): void
    {
        $this->assertSame('nl', app()->getLocale());
        $this->assertSame('Europe/Amsterdam', config('app.timezone'));
    }
}
